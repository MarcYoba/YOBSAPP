<?php

namespace App\Controller\Api;

use App\Entity\TontineCycle;
use App\Repository\TontineCycleRepository;
use App\Service\Tontine\TontineCycleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/tontine/cycles', name: 'api_tontine_cycles_')]
class TontineCycleController extends AbstractController
{
    public function __construct(
        private readonly TontineCycleService $cycleService,
        private readonly TontineCycleRepository $cycleRepository
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $cycles = $this->cycleRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(fn(TontineCycle $c) => [
            'id' => $c->getId(),
            'libelle' => $c->getLibelle(),
            'statut' => $c->getStatut(),
            'montantPart' => $c->getMontantPart(),
            'dureeSeances' => $c->getDureeSeances(),
            'totalPartsSouscrites' => $c->getTotalPartsSouscrites(),
            'totalPartsServies' => $c->getTotalPartsServies(),
            'soldeReserveTontine' => $c->getSoldeReserveTontine(),
            'dateDebut' => $c->getDateDebut()->format('Y-m-d'),
            'dateFinPrevue' => $c->getDateFinPrevue()->format('Y-m-d'),
        ], $cycles));
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    //#[IsGranted('ROLE_BUREAU_TONTINE')]
    public function create(Request $request): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            $cycle = $this->cycleService->creerCycleBrouillon($payload);

            return $this->json([
                'id' => $cycle->getId(),
                'statut' => $cycle->getStatut(),
                'message' => 'Cycle créé en brouillon. Ajoutez les souscriptions avant ouverture.',
            ], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/ouvrir', name: 'ouvrir', methods: ['POST'])]
    //#[IsGranted('ROLE_BUREAU_TONTINE')]
    public function ouvrir(TontineCycle $cycle): JsonResponse
    {
        try {
            $this->cycleService->ouvrirCycle($cycle);

            return $this->json([
                'id' => $cycle->getId(),
                'statut' => $cycle->getStatut(),
                'ouvertLe' => $cycle->getOuvertLe()?->format(\DateTimeInterface::ATOM),
            ]);
        } catch (\DomainException $e) {
            return $this->json([
                'error' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $e) {
            return $this->json([
                'error' => $e->getMessage(),
                'type' => $e::class,
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}/diagnostic', name: 'diagnostic', methods: ['GET'])]
    public function diagnostic(TontineCycle $cycle, Request $request): JsonResponse
    {
        $seancesRestantes = max(0, (int) $request->query->get('seancesRestantes', $cycle->getDureeSeances()));

        return $this->json($this->cycleService->getDiagnosticCycle($cycle, $seancesRestantes));
    }

    #[Route('/{id}/cloturer', name: 'cloturer', methods: ['POST'])]
    //#[IsGranted('ROLE_BUREAU_TONTINE')]
    public function cloturer(TontineCycle $cycle): JsonResponse
    {
        try {
            $this->cycleService->cloturerCycle($cycle);

            return $this->json([
                'id' => $cycle->getId(),
                'statut' => $cycle->getStatut(),
                'clotureLe' => $cycle->getClotureLe()?->format(\DateTimeInterface::ATOM),
            ]);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}