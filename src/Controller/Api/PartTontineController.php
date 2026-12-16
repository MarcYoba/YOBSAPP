<?php

namespace App\Controller\Api;

use App\Entity\PartTontine;
use App\Entity\TontineCycle;
use App\Repository\MembreRepository;
use App\Repository\PartTontineRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/part/tontine/{id}/souscriptions', name: 'api_tontine_souscriptions_')]
class PartTontineController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PartTontineRepository $partRepository,
        private readonly MembreRepository $membreRepository,
    ) {}

    #[Route('/liste', name: 'list', methods: ['GET'])]
    public function index(TontineCycle $cycle): JsonResponse
    {
        try {
            $parts = $this->partRepository->findBy(['cycle' => $cycle], ['id' => 'DESC']);

            $formatMembre = static function (?object $membre): ?string {
                if ($membre === null) {
                    return null;
                }
                if (method_exists($membre, 'getNomComplet') && $membre->getNomComplet()) {
                    return (string) $membre->getNomComplet();
                }

                $partsNom = [];
                if (method_exists($membre, 'getPrenom') && $membre->getPrenom()) {
                    $partsNom[] = (string) $membre->getPrenom();
                }
                if (method_exists($membre, 'getNom') && $membre->getNom()) {
                    $partsNom[] = (string) $membre->getNom();
                }

                if ($partsNom !== []) {
                    return implode(' ', $partsNom);
                }

                if (method_exists($membre, '__toString')) {
                    return (string) $membre;
                }

                return method_exists($membre, 'getId') ? 'Membre #' . $membre->getId() : null;
            };

            $data = array_map(static function (PartTontine $p) use ($formatMembre): array {
                $cotitulaires = [];
                foreach ($p->getCotitulaires() as $cot) {
                    $membreCot = method_exists($cot, 'getMembre') ? $cot->getMembre() : null;
                    $cotitulaires[] = [
                        'id' => $cot->getId(),
                        'membreId' => ($membreCot && method_exists($membreCot, 'getId')) ? $membreCot->getId() : null,
                        'nomComplet' => $formatMembre($membreCot),
                        'quotePart' => method_exists($cot, 'getQuotePart') ? $cot->getQuotePart() : null,
                    ];
                }

                $porteur = $p->getMembrePorteur();

                return [
                    'id' => $p->getId(),
                    'cycleId' => $p->getCycle()->getId(),
                    'membrePorteurId' => $porteur->getId(),
                    'membrePorteurNom' => $formatMembre($porteur),
                    'nombreParts' => (float) $p->getNombreParts(),
                    'equivalentParts' => (float) $p->getEquivalentParts(),
                    'estIndivision' => $p->isEstIndivision(),
                    'statut' => $p->getStatut(),
                    'estServie' => $p->isEstServie(),
                    'servieLe' => $p->getServieLe()?->format(\DateTimeInterface::ATOM),
                    'createdAt' => $p->getCreatedAt()->format(\DateTimeInterface::ATOM),
                    'cotitulaires' => $cotitulaires,
                ];
            }, $parts);

            return $this->json($data);
        } catch (\Throwable $e) {
            return $this->json([
                'error' => $e->getMessage(),
                'type' => $e::class,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function create(TontineCycle $cycle, Request $request): JsonResponse
    {
        try {
            if ($cycle->getStatut() !== TontineCycle::STATUT_BROUILLON) {
                throw new \DomainException(
                    'RG-TON-02 : Les souscriptions ne peuvent être ajoutées ou modifiées que sur un cycle en BROUILLON.'
                );
            }

            $content = trim($request->getContent());
            if ($content === '') {
                return $this->json(['error' => 'Corps JSON vide.'], Response::HTTP_BAD_REQUEST);
            }

            $payload = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
            }

            $rawPiece = trim((string) ($payload['membrePorteurId'] ?? ''));
            if ($rawPiece === '') {
                throw new \InvalidArgumentException('Le numéro de pièce du membre porteur est obligatoire.');
            }

            $membrePorteur = $this->membreRepository->findOneBy(['pieceNumero' => $rawPiece]);

            // Repli optionnel : si on a passé un vrai ID entier de membre et qu'aucune pièce ne correspond
            if (!$membrePorteur && ctype_digit($rawPiece)) {
                $membrePorteur = $this->membreRepository->find((int) $rawPiece);
            }

            if (!$membrePorteur) {
                throw new \InvalidArgumentException('Membre porteur introuvable.');
            }

            $nombreParts = isset($payload['nombreParts']) ? (float) $payload['nombreParts'] : 0.0;
            if ($nombreParts <= 0) {
                throw new \InvalidArgumentException('Le nombre de parts doit être supérieur à 0.');
            }

            // RG-TON-05 bis : pas strict de 0.25
            $centiemes = (int) round($nombreParts * 100);
            if ($centiemes % 25 !== 0) {
                throw new \DomainException(
                    'RG-TON-05 bis : Le nombre de parts doit être un multiple de 0,25 (ex: 0.25, 0.50, 0.75, 1.00).'
                );
            }

            $estIndivision = (bool) ($payload['estIndivision'] ?? false);
            $equivalentParts = isset($payload['equivalentParts'])
                ? (float) $payload['equivalentParts']
                : $nombreParts;

            if ($equivalentParts <= 0) {
                throw new \InvalidArgumentException('L’équivalent-parts doit être supérieur à 0.');
            }

            $part = new PartTontine();
            $part->setCycle($cycle);
            $part->setMembrePorteur($membrePorteur);
            $part->setNombreParts(number_format($nombreParts, 2, '.', ''));
            $part->setEquivalentParts(number_format($equivalentParts, 2, '.', ''));
            $part->setEstIndivision($estIndivision);
            $part->setStatut(PartTontine::STATUT_ACTIVE);
            $part->setEstServie(false);
            $part->setCreatedAt(new \DateTimeImmutable());

            // Si votre entité CotitulairePart est utilisée :
            // if ($estIndivision && is_array($payload['cotitulaires'] ?? null)) { ... }

            $this->em->persist($part);

            // Mise à jour du total des parts souscrites sur le cycle si la méthode existe
            if (method_exists($cycle, 'setTotalPartsSouscrites') && method_exists($cycle, 'getTotalPartsSouscrites')) {
                $nouveauTotal = (float) $cycle->getTotalPartsSouscrites() + $equivalentParts;
                $cycle->setTotalPartsSouscrites(number_format($nouveauTotal, 2, '.', ''));
            }

            $this->em->flush();

            return $this->json([
                'id' => $part->getId(),
                'cycleId' => $cycle->getId(),
                'membrePorteurId' => $membrePorteur->getId(),
                'nombreParts' => (float) $part->getNombreParts(),
                'equivalentParts' => (float) $part->getEquivalentParts(),
                'estIndivision' => $part->isEstIndivision(),
                'statut' => $part->getStatut(),
                'message' => 'Souscription enregistrée avec succès.',
            ], Response::HTTP_CREATED);
        } catch (\JsonException $e) {
            return $this->json(['error' => 'JSON mal formé : ' . $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\InvalidArgumentException|\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $e) {
            return $this->json([
                'error' => $e->getMessage(),
                'type' => $e::class,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}