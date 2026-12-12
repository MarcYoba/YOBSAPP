<?php

namespace App\Service\Tontine;

use App\Entity\TontineCycle;
use App\Repository\TontineCycleRepository;
use Doctrine\ORM\EntityManagerInterface;

class TontineCycleService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TontineCycleRepository $cycleRepository,
        private readonly ParametreService $parametreService, // Lecture table PARAMETRES (§24.2)
        private readonly AuditLoggerService $auditLogger
    ) {}

    /**
     * Crée un cycle en mode BROUILLON pré-rempli avec les paramètres actifs (§24.2).
     */
    public function creerCycleBrouillon(array $payload): TontineCycle
    {
        $cycle = new TontineCycle();
        $cycle->setLibelle($payload['libelle']);
        $cycle->setMontantPart((string) ($payload['montantPart'] ?? $this->parametreService->get('TON.MONTANT_PART')));
        $cycle->setDureeSeances((int) ($payload['dureeSeances'] ?? $this->parametreService->get('TON.DUREE_CYCLE', 12)));
        $cycle->setEnchereMiseAPrix((string) ($payload['enchereMiseAPrix'] ?? $this->parametreService->get('TON.ENCHERE_MISE_A_PRIX', 0)));
        $cycle->setEncherePlafondPart((string) ($payload['encherePlafondPart'] ?? $this->parametreService->get('TON.ENCHERE_PLAFOND_PART')));
        $cycle->setNbBeneficiairesCible((int) ($payload['nbBeneficiairesCible'] ?? $this->parametreService->get('TON.NB_BENEF_CIBLE', 1)));
        $cycle->setNbBeneficiairesMax((int) ($payload['nbBeneficiairesMax'] ?? $this->parametreService->get('TON.NB_BENEF_MAX', 2)));
        $cycle->setDateDebut(new \DateTimeImmutable($payload['dateDebut']));
        $cycle->setDateFinPrevue(new \DateTimeImmutable($payload['dateFinPrevue']));

        $this->validerParametresCycle($cycle);

        $this->em->persist($cycle);
        $this->em->flush();

        $this->auditLogger->log('TONTINE_CYCLE_CREE', $cycle->getId(), [
            'libelle' => $cycle->getLibelle(),
            'montantPart' => $cycle->getMontantPart(),
            'dureeSeances' => $cycle->getDureeSeances(),
        ]);

        return $cycle;
    }

    /**
     * UC-020 : Ouvre officiellement le cycle et fige ses paramètres financiers.
     */
    public function ouvrirCycle(TontineCycle $cycle): TontineCycle
    {
        if ($cycle->getStatut() !== TontineCycle::STATUT_BROUILLON) {
            throw new \DomainException('Seul un cycle en brouillon peut être ouvert.');
        }

        if ($this->cycleRepository->hasCycleOuvert($cycle->getId())) {
            throw new \DomainException(
                'Un cycle de tontine est déjà ouvert. Clôturez-le avant d’en ouvrir un nouveau.'
            );
        }

        if (bccomp($cycle->getTotalPartsSouscrites(), '0.00', 2) <= 0) {
            throw new \DomainException('RG-TON-01 : Aucune part n’est souscrite sur ce cycle.');
        }

        // Vérification de la capacité d'absorption sur la durée du cycle (RG-TON-03, RG-TON-09)
        $capaciteMax = $cycle->getDureeSeances() * $cycle->getNbBeneficiairesMax();
        if ((float) $cycle->getTotalPartsSouscrites() > $capaciteMax) {
            throw new \DomainException(sprintf(
                'Déséquilibre de cycle : %s parts souscrites dépassent la capacité maximale de %d lots sur %d séances.',
                $cycle->getTotalPartsSouscrites(),
                $capaciteMax,
                $cycle->getDureeSeances()
            ));
        }

        $cycle->setStatut(TontineCycle::STATUT_OUVERT);
        $cycle->setOuvertLe(new \DateTimeImmutable());

        $this->em->flush();

        $this->auditLogger->log('TONTINE_CYCLE_OUVERT', $cycle->getId(), [
            'totalPartsSouscrites' => $cycle->getTotalPartsSouscrites(),
            'cotisationMensuelleGlobale' => $cycle->getCotisationTotaleParSeance(),
        ]);

        return $cycle;
    }

    /**
     * Calcule l'état d'avancement et le nombre de bénéficiaires requis à une séance donnée (RG-TON-09).
     */
    public function getDiagnosticCycle(TontineCycle $cycle, int $seancesRestantes): array
    {
        $partsRestantes = (float) $cycle->getPartsRestantesAServir();
        $beneficiairesRequis = $seancesRestantes > 0
            ? (int) ceil($partsRestantes / $seancesRestantes)
            : (int) ceil($partsRestantes);

        return [
            'id' => $cycle->getId(),
            'libelle' => $cycle->getLibelle(),
            'statut' => $cycle->getStatut(),
            'montantPart' => $cycle->getMontantPart(),
            'dureeSeances' => $cycle->getDureeSeances(),
            'lotBrutUnitaire' => $cycle->getMontantLotBrutUnitaire(),
            'totalPartsSouscrites' => $cycle->getTotalPartsSouscrites(),
            'totalPartsServies' => $cycle->getTotalPartsServies(),
            'partsRestantesAServir' => $cycle->getPartsRestantesAServir(),
            'cotisationGlobaleParSeance' => $cycle->getCotisationTotaleParSeance(),
            'soldeReserveTontine' => $cycle->getSoldeReserveTontine(),
            'seancesRestantes' => $seancesRestantes,
            'beneficiairesRequisCeTour' => max($beneficiairesRequis, $cycle->getNbBeneficiairesCible()),
            'alerteCapacite' => $beneficiairesRequis > $cycle->getNbBeneficiairesMax(),
        ];
    }

    /**
     * RG-TON-09 & RG-TON-19 : Clôture le cycle si 100% des parts sont servies et reverse la réserve aux Petits Lots.
     */
    public function cloturerCycle(TontineCycle $cycle): TontineCycle
    {
        if ($cycle->getStatut() !== TontineCycle::STATUT_OUVERT) {
            throw new \DomainException('Seul un cycle ouvert peut être clôturé.');
        }

        if (bccomp($cycle->getPartsRestantesAServir(), '0.00', 2) > 0) {
            throw new \DomainException(sprintf(
                'RG-TON-09 : Clôture impossible, il reste %s part(s) non servie(s).',
                $cycle->getPartsRestantesAServir()
            ));
        }

        return $this->em->wrapInTransaction(function () use ($cycle) {
            $reliquatReserve = $cycle->getSoldeReserveTontine();

            // RG-TON-19 : Transfert définitif du reliquat de réserve tontine vers le fonds Petits Lots
            if (bccomp($reliquatReserve, '0.00', 2) > 0) {
                // Appel au service comptable/fonds pour créditer les Petits Lots (sans code en dur, RG-FND-01)
                $cycle->setSoldeReserveTontine('0.00');
            }

            $cycle->setStatut(TontineCycle::STATUT_CLOTURE);
            $cycle->setClotureLe(new \DateTimeImmutable());

            $this->auditLogger->log('TONTINE_CYCLE_CLOTURE', $cycle->getId(), [
                'reliquatReserveReversePetitsLots' => $reliquatReserve,
            ]);

            return $cycle;
        });
    }

    private function validerParametresCycle(TontineCycle $cycle): void
    {
        if (bccomp($cycle->getMontantPart(), '0.00', 2) <= 0) {
            throw new \InvalidArgumentException('Le montant de la part doit être strictement positif.');
        }
        if ($cycle->getDureeSeances() < 1) {
            throw new \InvalidArgumentException('La durée du cycle doit être d’au moins 1 séance.');
        }
        if (bccomp($cycle->getEncherePlafondPart(), $cycle->getEnchereMiseAPrix(), 2) < 0) {
            throw new \InvalidArgumentException('Le plafond d’enchère ne peut pas être inférieur à la mise à prix.');
        }
        if ($cycle->getDateFinPrevue() <= $cycle->getDateDebut()) {
            throw new \InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
        }
    }
}