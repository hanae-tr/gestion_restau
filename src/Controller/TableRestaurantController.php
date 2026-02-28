<?php

namespace App\Controller;

use App\Entity\TableRestaurant;
use App\Form\TableRestaurantType;
use App\Repository\TableRestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/table')]
class TableRestaurantController extends AbstractController
{
    #[Route('/', name: 'app_table_index', methods: ['GET'])]
    public function index(TableRestaurantRepository $tableRepository): Response
    {
        return $this->render('table_restaurant/index.html.twig', [
            'tables' => $tableRepository->findBy([], ['numero' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_table_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $table = new TableRestaurant();
        $form = $this->createForm(TableRestaurantType::class, $table);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($table);
            $entityManager->flush();

            $this->addFlash('success', 'Table créée avec succès!');
            return $this->redirectToRoute('app_table_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('table_restaurant/new.html.twig', [
            'table' => $table,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_table_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, TableRestaurant $table, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TableRestaurantType::class, $table);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Table modifiée avec succès!');
            return $this->redirectToRoute('app_table_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('table_restaurant/edit.html.twig', [
            'table' => $table,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_table_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, TableRestaurant $table, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$table->getId(), $request->request->get('_token'))) {
            $entityManager->remove($table);
            $entityManager->flush();
            $this->addFlash('success', 'Table supprimée avec succès!');
        }

        return $this->redirectToRoute('app_table_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/changer-statut/{statut}', name: 'app_table_changer_statut', methods: ['POST'])]
    public function changerStatut(
        TableRestaurant $table,
        string $statut,
        EntityManagerInterface $entityManager
    ): Response {
        $statutsValides = ['libre', 'occupee', 'reservee'];
        
        if (in_array($statut, $statutsValides)) {
            $table->setStatut($statut);
            $entityManager->flush();
            
            return $this->json(['success' => true, 'statut' => $statut]);
        }

        return $this->json(['success' => false], 400);
    }
}