<?php

namespace App\Controller;

use App\Entity\Fonds;
use App\Entity\User;
use App\Repository\FondsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/fonds', name: 'api_fonds_')]
final class FondsController extends AbstractController
{
    private const STATUTS_AUTORISES = [
        'En préparation',
        'Actif',
        'Suspendu',
        'Clôturé',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FondsRepository $fondsRepository
    ) {
    }

    #[Route('/liste', name: 'list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        try {
            $statut = trim((string) $request->query->get('statut', ''));
            $nature = trim((string) $request->query->get('nature', ''));
            $search = mb_strtolower(trim((string) $request->query->get('q', '')));

            $qb = $this->fondsRepository->createQueryBuilder('f')
                ->orderBy('f.ordreAffichage', 'ASC')
                ->addOrderBy('f.id', 'ASC');

            if ($statut !== '') {
                $qb->andWhere('f.statut = :statut')
                   ->setParameter('statut', $statut);
            }

            if ($nature !== '') {
                $qb->andWhere('f.nature = :nature')
                   ->setParameter('nature', $nature);
            }

            /** @var Fonds[] $fondsList */
            $fondsList = $qb->getQuery()->getResult();

            if ($search !== '') {
                $fondsList = array_values(array_filter(
                    $fondsList,
                    static function (Fonds $f) use ($search): bool {
                        $code = mb_strtolower((string) ($f->getCode() ?? ''));
                        $libelle = mb_strtolower((string) ($f->getLibelle() ?? ''));
                        $description = mb_strtolower((string) ($f->getDescription() ?? ''));
                        $natureVal = mb_strtolower((string) ($f->getNature() ?? ''));

                        return str_contains($code, $search)
                            || str_contains($libelle, $search)
                            || str_contains($description, $search)
                            || str_contains($natureVal, $search);
                    }
                ));
            }

            $data = array_map(static function (Fonds $f): array {
                $getBool = static function (object $obj, array $methods): bool {
                    foreach ($methods as $m) {
                        if (method_exists($obj, $m)) {
                            return (bool) $obj->$m();
                        }
                    }
                    return false;
                };

                $getVal = static function (object $obj, array $methods, mixed $default = null): mixed {
                    foreach ($methods as $m) {
                        if (method_exists($obj, $m)) {
                            return $obj->$m();
                        }
                    }
                    return $default;
                };

                $dateOuverture = $getVal($f, ['getDateOuverture']);
                if ($dateOuverture instanceof \DateTimeInterface) {
                    $dateOuverture = $dateOuverture->format(\DateTimeInterface::ATOM);
                }

                return [
                    'id' => $f->getId(),
                    'code' => $getVal($f, ['getCode']),
                    'libelle' => $getVal($f, ['getLibelle']),
                    'description' => $getVal($f, ['getDescription']),
                    'nature' => $getVal($f, ['getNature']),
                    'statut' => $getVal($f, ['getStatut']),
                    'ordreAffichage' => $getVal($f, ['getOrdreAffichage'], 0),
                    'miseInitiale' => (float) ($getVal($f, ['getMiseInitiale'], 0) ?? 0),
                    'cleDroits' => $getVal($f, ['getCleDroits']),
                    'modeValorisation' => $getVal($f, ['getModeValorisation']),
                    'seVend' => $getBool($f, ['isSeVend', 'getSeVend']),
                    'dureeMax' => $getVal($f, ['getDureeMax']),
                    'miseAprix' => (float) ($getVal($f, ['getMiseAprix'], 0) ?? 0),
                    'tauxPlafondStatutaire' => (float) ($getVal($f, ['getTauxPlafondStatutaire'], 0) ?? 0),
                    'plafondAchat' => (float) ($getVal($f, ['getPlafondAchat'], 0) ?? 0),
                    'uniciteDette' => $getBool($f, ['isUniciteDette', 'getUniciteDette']),
                    'groupeAlternance' => $getVal($f, ['getGroupeAlternance']),
                    'destInterets' => $getVal($f, ['getDestInterets']),
                    'fondsAutovente' => $getBool($f, ['isFondsAutovente', 'getFondsAutovente']),
                    'forfaitDefaut' => (float) ($getVal($f, ['getForfaitDefaut'], 0) ?? 0),
                    'randCascade' => $getVal($f, ['getRandCascade']),
                    'chargesAvantVente' => (float) ($getVal($f, ['getChargesAvantVente'], 0) ?? 0),
                    'transfertCloture' => $getVal($f, ['getTransfertCloture']),
                    'seuilTresorerie' => (float) ($getVal($f, ['getSeuilTresorerie'], 0) ?? 0),
                    'seuilPlancher' => (float) ($getVal($f, ['getSeuilPlancher'], 0) ?? 0),
                    'objetsFinances' => $getVal($f, ['getObjetsFinances']),
                    'rssExigee' => $getBool($f, ['isRssExigee', 'getRssExigee']),
                    'fondsModele' => $getVal($f, ['getFondsModele']),
                    'resolutionCreation' => $getVal($f, ['getResolutionCreation']),
                    'dateOuverture' => $dateOuverture,
                    'soldeDisponible' => (float) ($getVal($f, ['getSoldeDisponible'], 0) ?? 0),
                    'encours' => (float) ($getVal($f, ['getEncours'], 0) ?? 0),
                ];
            }, $fondsList);

            return $this->json($data);
        } catch (\Throwable $e) {
            return $this->json([
                'error' => $e->getMessage(),
                'type' => $e::class,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/check-code/{code}', name: 'api_fonds_check_code', methods: ['GET'])]
    public function checkCode(string $code, FondsRepository $fondsRepository): JsonResponse
    {
        $normalizedCode = $code !== null ? strtoupper(trim($code)) : '';

        if ($normalizedCode === '') {
           // return $this->json(['message' => 'Le paramètre "code" est requis.'], 400);
        }

        // Recherche en base sur la colonne "code"
        // (Si le code est unique par utilisateur plutôt que globalement, ajoutez : 'user' => $this->getUser())
         $fondsExistant = $fondsRepository->findOneBy([
             'code' => $normalizedCode,
         ]);

         if ($fondsExistant) {
            return $this->json(true);
         }else{
            return $this->json(false);
         }

        // Retourne directement true si le fonds existe déjà, false sinon
        
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Fonds $fonds): JsonResponse
    {
        return $this->json([
            'id' => $fonds->getId(),
            'code' => $fonds->getCode(),
            'libelle' => $fonds->getLibelle(),
            'description' => $fonds->getDescription(),
            'nature' => $fonds->getNature(),
            'statut' => $fonds->getStatut(),
            'soldeDisponible' => (float) ($fonds->getSoldeDisponible() ?? 0),
            'encours' => (float) ($fonds->getEncours() ?? 0),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['message' => 'Utilisateur non authentifié.'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $payload = $this->decodeJson($request);
        if (!is_array($payload)) {
            return $this->json(
                ['message' => 'Payload JSON invalide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $code = strtoupper(trim((string) ($payload['code'] ?? '')));
        if ($code === '') {
            return $this->json(
                ['message' => 'Le code du fonds est obligatoire.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($this->fondsRepository->findOneBy(['code' => $code])) {
            return $this->json(
                ['message' => sprintf('Un fonds avec le code "%s" existe déjà.', $code)],
                Response::HTTP_CONFLICT
            );
        }

        $fonds = new Fonds();
        $fonds->setCode($code);
        $fonds->setUser($user);

        $this->hydrateFonds($fonds, $payload, isCreation: true);

        // Garantit les soldes initiaux à la création
        $fonds->setSoldeDisponible(0.0);
        $fonds->setEncours(0.0);

        $erreurRegle = $this->validerReglesFonds($fonds);
        if ($erreurRegle !== null) {
            return $this->json(
                ['message' => $erreurRegle],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        try {
            $this->entityManager->persist($fonds);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            return $this->json(
                ['message' => 'Erreur lors de l\'enregistrement du fonds.'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        return $this->json($this->serializeFonds($fonds), Response::HTTP_CREATED);
        //return $this->json(['message' => 'Fonction de création de fonds Teste.'], Response::HTTP_CREATED);
    }

    #[Route('/{id}/dupliquer', name: 'duplicate', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function duplicate(int $id, Request $request): JsonResponse
    {
        $modele = $this->fondsRepository->find($id);
        if (!$modele) {
            return $this->json(['message' => 'Fonds modèle introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $payload = $this->decodeJson($request) ?? [];
        $nouveauCode = strtoupper(trim((string) ($payload['code'] ?? '')));
        if ($nouveauCode === '') {
            return $this->json(
                ['message' => 'Un nouveau code est requis pour dupliquer le fonds modèle (RG-FND-04).'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        if ($this->fondsRepository->findOneBy(['code' => $nouveauCode])) {
            return $this->json(
                ['message' => sprintf('Le code "%s" est déjà utilisé.', $nouveauCode)],
                Response::HTTP_CONFLICT
            );
        }

        $clone = new Fonds();
        $clone->setCode($nouveauCode);
        $clone->setLibelle((string) ($payload['libelle'] ?? ($modele->getLibelle() . ' (Copie)')));
        $clone->setDescription((string) ($payload['description'] ?? $modele->getDescription()));
        $clone->setNature((string) ($payload['nature'] ?? $modele->getNature()));
        $clone->setStatut('En préparation');
        $clone->setOrdreAffichage((string) ($payload['ordreAffichage'] ?? $modele->getOrdreAffichage()));
        $clone->setMiseInitiale($modele->getMiseInitiale());
        $clone->setCleDroits($modele->getCleDroits());
        $clone->setModeValorisation($modele->getModeValorisation());
        $clone->setSeVend($modele->getSeVend());
        $clone->setDureeMax($modele->getDureeMax());
        $clone->setMiseAprix($modele->getMiseAprix());
        $clone->setTauxPlafondStatutaire($modele->getTauxPlafondStatutaire());
        $clone->setPlafondAchat($modele->getPlafondAchat());
        $clone->setUniciteDette($modele->getUniciteDette());
        $clone->setGroupeAlternance($modele->getGroupeAlternance());
        $clone->setDestInterets($modele->getDestInterets());
        $clone->setFondsAutovente($modele->getFondsAutovente());
        $clone->setForfaitDefaut($modele->getForfaitDefaut());
        $clone->setRandCascade($modele->getRandCascade());
        $clone->setChargesAvantVente($modele->getChargesAvantVente());
        $clone->setTransfertCloture($modele->getTransfertCloture());
        $clone->setSeuilTresorerie($modele->getSeuilTresorerie());
        $clone->setSeuilPlancher($modele->getSeuilPlancher());
        $clone->setObjetsFinances($modele->getObjetsFinances());
        $clone->setRssExigee($modele->getRssExigee());
        $clone->setFondsModele((string) $modele->getCode());
        $clone->setResolutionCreation((string) ($payload['resolutionCreation'] ?? ''));
        $clone->setDateOuverture($modele->getDateOuverture() ?? new \DateTime());
        $clone->setSoldeDisponible(0.0);
        $clone->setEncours(0.0);
        $clone->setUser($this->getUser());

        $this->hydrateFonds($clone, $payload, isCreation: true);

        $erreurRegle = $this->validerReglesFonds($clone);
        if ($erreurRegle !== null) {
            return $this->json(['message' => $erreurRegle], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->entityManager->persist($clone);
        $this->entityManager->flush();

        return $this->json($this->serializeFonds($clone), Response::HTTP_CREATED);
    }

    #[Route('/{code}/update', name: 'update_by_code', methods: ['PUT', 'PATCH'])]
    public function update(string $code, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['message' => 'Utilisateur non authentifié.'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $normalizedCode = strtoupper(trim($code));
        $fonds = $this->fondsRepository->findOneBy(['code' => $normalizedCode]);

        if (!$fonds instanceof Fonds) {
            return $this->json(
                ['message' => sprintf('Aucun fonds trouvé avec le code "%s".', $normalizedCode)],
                Response::HTTP_NOT_FOUND
            );
        }

        $payload = $this->decodeJson($request);
        if (!is_array($payload)) {
            return $this->json(
                ['message' => 'Payload JSON invalide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $this->hydrateFonds($fonds, $payload, isCreation: false);

        $erreurRegle = $this->validerReglesFonds($fonds);
        if ($erreurRegle !== null) {
            return $this->json(
                ['message' => $erreurRegle],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        try {
            $this->entityManager->flush();
        } catch (\Throwable) {
            return $this->json(
                ['message' => 'Erreur lors de la mise à jour du fonds.'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        return $this->json($this->serializeFonds($fonds), Response::HTTP_OK);
    }

    #[Route('/{id}/cloturer', name: 'close', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function close(int $id): JsonResponse
    {
        $fonds = $this->fondsRepository->find($id);
        if (!$fonds) {
            return $this->json(['message' => 'Fonds introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $solde = (float) ($fonds->getSoldeDisponible() ?? 0.0);
        $encours = (float) ($fonds->getEncours() ?? 0.0);

        // RG-FND-15 : clôture soumise à disponible nul et créances recouvrées
        if ($solde !== 0.0 || $encours !== 0.0) {
            return $this->json([
                'message' => sprintf(
                    'RG-FND-15 : clôture refusée tant que le solde disponible (%.2f) ou l\'encours (%.2f) n\'est pas nul.',
                    $solde,
                    $encours
                ),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $fonds->setStatut('Clôturé');
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Fonds clôturé avec conservation de l\'historique (RG-FND-16).',
            'fonds' => $this->serializeFonds($fonds),
        ]);
    }

    private function decodeJson(Request $request): ?array
    {
        $content = $request->getContent();
        if ($content === '') {
            return null;
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function hydrateFonds(Fonds $fonds, array $data, bool $isCreation): void
    {
        if (array_key_exists('libelle', $data)) {
            $fonds->setLibelle((string) $data['libelle']);
        } elseif ($isCreation && $fonds->getLibelle() === null) {
            $fonds->setLibelle('');
        }

        if (array_key_exists('description', $data)) {
            $fonds->setDescription((string) $data['description']);
        } elseif ($isCreation && $fonds->getDescription() === null) {
            $fonds->setDescription('');
        }

        if (array_key_exists('nature', $data)) {
            $fonds->setNature((string) $data['nature']);
        } elseif ($isCreation && $fonds->getNature() === null) {
            $fonds->setNature('Fonds vendeur');
        }

        if (array_key_exists('statut', $data)) {
            $fonds->setStatut((string) $data['statut']);
        } elseif ($isCreation && $fonds->getStatut() === null) {
            $fonds->setStatut('En préparation');
        }

        if (array_key_exists('ordreAffichage', $data)) {
            $fonds->setOrdreAffichage((string) $data['ordreAffichage']);
        } elseif ($isCreation && $fonds->getOrdreAffichage() === null) {
            $fonds->setOrdreAffichage('1');
        }

        if (array_key_exists('miseInitiale', $data)) {
            $fonds->setMiseInitiale((float) $data['miseInitiale']);
        } elseif ($isCreation && $fonds->getMiseInitiale() === null) {
            $fonds->setMiseInitiale(0.0);
        }

        if (array_key_exists('cleDroits', $data)) {
            $fonds->setCleDroits((string) $data['cleDroits']);
        } elseif ($isCreation && $fonds->getCleDroits() === null) {
            $fonds->setCleDroits('Parts égales par membre');
        }

        if (array_key_exists('modeValorisation', $data)) {
            $fonds->setModeValorisation((string) $data['modeValorisation']);
        } elseif ($isCreation && $fonds->getModeValorisation() === null) {
            $fonds->setModeValorisation('Standard');
        }

        if (array_key_exists('seVend', $data)) {
            $fonds->setSeVend((bool) $data['seVend']);
        } elseif ($isCreation && $fonds->isSeVend() === null) {
            $fonds->setSeVend(false);
        }

        if (array_key_exists('dureeMax', $data)) {
            $fonds->setDureeMax((string) $data['dureeMax']);
        } elseif ($isCreation && $fonds->getDureeMax() === null) {
            $fonds->setDureeMax('2 mois');
        }

        if (array_key_exists('miseAprix', $data)) {
            $fonds->setMiseAprix((float) $data['miseAprix']);
        } elseif ($isCreation && $fonds->getMiseAprix() === null) {
            $fonds->setMiseAprix(0.0);
        }

        if (array_key_exists('tauxPlafondStatutaire', $data)) {
            $fonds->setTauxPlafondStatutaire((float) $data['tauxPlafondStatutaire']);
        } elseif ($isCreation && $fonds->getTauxPlafondStatutaire() === null) {
            $fonds->setTauxPlafondStatutaire(0.0);
        }

        if (array_key_exists('plafondAchat', $data)) {
            $fonds->setPlafondAchat((float) $data['plafondAchat']);
        } elseif ($isCreation && $fonds->getPlafondAchat() === null) {
            $fonds->setPlafondAchat(0.0);
        }

        if (array_key_exists('uniciteDette', $data)) {
            $fonds->setUniciteDette((bool) $data['uniciteDette']);
        } elseif ($isCreation && $fonds->isUniciteDette() === null) {
            $fonds->setUniciteDette(false);
        }

        if (array_key_exists('groupeAlternance', $data)) {
            $fonds->setGroupeAlternance((string) $data['groupeAlternance']);
        } elseif ($isCreation && $fonds->getGroupeAlternance() === null) {
            $fonds->setGroupeAlternance('Aucun');
        }

        if (array_key_exists('destInterets', $data)) {
            $fonds->setDestInterets((string) $data['destInterets']);
        } elseif ($isCreation && $fonds->getDestInterets() === null) {
            $fonds->setDestInterets((string) $fonds->getCode());
        }

        if (array_key_exists('fondsAutovente', $data)) {
            $fonds->setFondsAutovente((string) $data['fondsAutovente']);
        } elseif ($isCreation && $fonds->getFondsAutovente() === null) {
            $fonds->setFondsAutovente((string) $fonds->getCode());
        }

        if (array_key_exists('forfaitDefaut', $data)) {
            $fonds->setForfaitDefaut((float) $data['forfaitDefaut']);
        } elseif ($isCreation && $fonds->getForfaitDefaut() === null) {
            $fonds->setForfaitDefaut(0.0);
        }

        if (array_key_exists('randCascade', $data)) {
            $fonds->setRandCascade((int) $data['randCascade']);
        } elseif ($isCreation && $fonds->getRandCascade() === null) {
            $fonds->setRandCascade(1);
        }

        if (array_key_exists('chargesAvantVente', $data)) {
            $fonds->setChargesAvantVente((float) $data['chargesAvantVente']);
        } elseif ($isCreation && $fonds->getChargesAvantVente() === null) {
            $fonds->setChargesAvantVente(0.0);
        }

        if (array_key_exists('transfertCloture', $data)) {
            $fonds->setTransfertCloture((string) $data['transfertCloture']);
        } elseif ($isCreation && $fonds->getTransfertCloture() === null) {
            $fonds->setTransfertCloture('Aucun');
        }

        if (array_key_exists('seuilTresorerie', $data)) {
            $fonds->setSeuilTresorerie((float) $data['seuilTresorerie']);
        } elseif ($isCreation && $fonds->getSeuilTresorerie() === null) {
            $fonds->setSeuilTresorerie(0.0);
        }

        if (array_key_exists('seuilPlancher', $data)) {
            $fonds->setSeuilPlancher((float) $data['seuilPlancher']);
        } elseif ($isCreation && $fonds->getSeuilPlancher() === null) {
            $fonds->setSeuilPlancher(0.0);
        }

        if (array_key_exists('objetsFinances', $data)) {
            $fonds->setObjetsFinances((string) $data['objetsFinances']);
        } elseif ($isCreation && $fonds->getObjetsFinances() === null) {
            $fonds->setObjetsFinances('Aucun');
        }

        if (array_key_exists('rssExigee', $data)) {
            $fonds->setRssExigee((string) $data['rssExigee']);
        } elseif ($isCreation && $fonds->getRssExigee() === null) {
            $fonds->setRssExigee('Oui');
        }

        if (array_key_exists('fondsModele', $data)) {
            $fonds->setFondsModele((string) $data['fondsModele']);
        } elseif ($isCreation && $fonds->getFondsModele() === null) {
            $fonds->setFondsModele('0');
        }

        if (array_key_exists('resolutionCreation', $data)) {
            $fonds->setResolutionCreation((string) $data['resolutionCreation']);
        } elseif ($isCreation && $fonds->getResolutionCreation() === null) {
            $fonds->setResolutionCreation('0');
        }

        if (array_key_exists('dateOuverture', $data) && is_string($data['dateOuverture']) && $data['dateOuverture'] !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $data['dateOuverture']) ?: new \DateTime($data['dateOuverture']);
            $fonds->setDateOuverture($date);
        } elseif ($isCreation && $fonds->getDateOuverture() === null) {
            $fonds->setDateOuverture(new \DateTime());
        }

        if (array_key_exists('soldeDisponible', $data)) {
            $fonds->setSoldeDisponible((float) $data['soldeDisponible']);
        }

        if (array_key_exists('encours', $data)) {
            $fonds->setEncours((float) $data['encours']);
        }
    }

    private function validerReglesFonds(Fonds $fonds): ?string
    {
        $statut = (string) $fonds->getStatut();
        if (!in_array($statut, self::STATUTS_AUTORISES, true)) {
            return sprintf('RG-FND-14 : statut "%s" invalide.', $statut);
        }

        // RG-FND-06 : résolution d'assemblée requise
        if (trim((string) $fonds->getResolutionCreation()) === '') {
            return 'RG-FND-06 : la résolution d\'assemblée est obligatoire.';
        }

        // RG-FND-08 : contrôles bloquants avant activation
        if ($statut === 'Actif') {
            if (trim((string) $fonds->getLibelle()) === '') {
                return 'RG-FND-08 : le libellé est obligatoire pour activer un fonds.';
            }

            if ($fonds->IsSeVend() === true) {
                if (
                    trim((string) $fonds->getDureeMax()) === ''
                    || (float) ($fonds->getMiseAprix() ?? 0) <= 0
                    || (float) ($fonds->getTauxPlafondStatutaire() ?? 0) <= 0
                    || (float) ($fonds->getPlafondAchat() ?? 0) <= 0
                ) {
                    return 'RG-FND-08 : durée max, mise à prix (> 0), taux plafond statutaire et plafond d\'achat sont requis pour un fonds vendeur actif.';
                }
            }

            $transfert = trim((string) ($fonds->getTransfertCloture() ?? ''));
            if (
                $transfert !== ''
                && mb_strtolower($transfert) !== 'aucun'
                && strtoupper($transfert) === strtoupper((string) $fonds->getCode())
            ) {
                return 'RG-FND-08 : le fonds destinataire du transfert de clôture doit être distinct du fonds lui-même.';
            }
        }

        return null;
    }

    private function serializeFonds(Fonds $fonds): array
    {
        return [
            'id' => method_exists($fonds, 'getId') ? $fonds->getId() : null,
            'code' => $fonds->getCode(),
            'libelle' => $fonds->getLibelle(),
            'description' => $fonds->getDescription(),
            'nature' => $fonds->getNature(),
            'statut' => $fonds->getStatut(),
            'ordreAffichage' => $fonds->getOrdreAffichage(),
            'miseInitiale' => $fonds->getMiseInitiale(),
            'cleDroits' => $fonds->getCleDroits(),
            'modeValorisation' => $fonds->getModeValorisation(),
            'seVend' => $fonds->IsSeVend(),
            'dureeMax' => $fonds->getDureeMax(),
            'miseAprix' => $fonds->getMiseAprix(),
            'tauxPlafondStatutaire' => $fonds->getTauxPlafondStatutaire(),
            'plafondAchat' => $fonds->getPlafondAchat(),
            'uniciteDette' => $fonds->IsUniciteDette(),
            'groupeAlternance' => $fonds->getGroupeAlternance(),
            'destInterets' => $fonds->getDestInterets(),
            'fondsAutovente' => $fonds->getFondsAutovente(),
            'forfaitDefaut' => $fonds->getForfaitDefaut(),
            'randCascade' => $fonds->getRandCascade(),
            'chargesAvantVente' => $fonds->getChargesAvantVente(),
            'transfertCloture' => $fonds->getTransfertCloture(),
            'seuilTresorerie' => $fonds->getSeuilTresorerie(),
            'seuilPlancher' => $fonds->getSeuilPlancher(),
            'objetsFinances' => $fonds->getObjetsFinances(),
            'rssExigee' => $fonds->getRssExigee(),
            'fondsModele' => $fonds->getFondsModele(),
            'resolutionCreation' => $fonds->getResolutionCreation(),
            'dateOuverture' => $fonds->getDateOuverture()?->format('Y-m-d'),
            'soldeDisponible' => $fonds->getSoldeDisponible(),
            'encours' => $fonds->getEncours(),
        ];
    }
}
