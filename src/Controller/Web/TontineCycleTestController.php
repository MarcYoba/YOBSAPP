<?php

namespace App\Controller\Web;

use App\Entity\TontineCycle;
use App\Repository\TontineCycleRepository;
use App\Service\Tontine\TontineCycleService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/test/tontine/cycles', name: 'test_tontine_cycles_')]
class TontineCycleTestController extends AbstractController
{
    public function __construct(
        private readonly TontineCycleService $cycleService,
        private readonly TontineCycleRepository $cycleRepository
    ) {}

    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            try {
                $cycle = $this->cycleService->creerCycleBrouillon([
                    'libelle' => $request->request->get('libelle'),
                    'montantPart' => $request->request->get('montantPart'),
                    'dureeSeances' => (int) $request->request->get('dureeSeances', 12),
                    'enchereMiseAPrix' => $request->request->get('enchereMiseAPrix', 0),
                    'encherePlafondPart' => $request->request->get('encherePlafondPart'),
                    'nbBeneficiairesCible' => (int) $request->request->get('nbBeneficiairesCible', 1),
                    'nbBeneficiairesMax' => (int) $request->request->get('nbBeneficiairesMax', 2),
                    'dateDebut' => $request->request->get('dateDebut'),
                    'dateFinPrevue' => $request->request->get('dateFinPrevue'),
                ]);

                $this->addFlash('success', sprintf('Cycle #%d "%s" créé en BROUILLON.', $cycle->getId(), $cycle->getLibelle()));
                return $this->redirectToRoute('test_tontine_cycles_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('web/tontine/index.html.twig', [
            'cycles' => $this->cycleRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/{id}/ouvrir', name: 'ouvrir', methods: ['POST'])]
    public function ouvrir(TontineCycle $cycle): Response
    {
        try {
            $this->cycleService->ouvrirCycle($cycle);
            $this->addFlash('success', sprintf('Cycle #%d ouvert avec succès.', $cycle->getId()));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('test_tontine_cycles_index');
    }

    #[Route('/{id}/cloturer', name: 'cloturer', methods: ['POST'])]
    public function cloturer(TontineCycle $cycle): Response
    {
        try {
            $this->cycleService->cloturerCycle($cycle);
            $this->addFlash('success', sprintf('Cycle #%d clôturé.', $cycle->getId()));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('test_tontine_cycles_index');
    }
}
