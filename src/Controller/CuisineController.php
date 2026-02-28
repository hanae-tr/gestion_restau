<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Repository\LigneCommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cuisine')]
class CuisineController extends AbstractController
{
    #[Route('/', name: 'app_cuisine_index')]
    public function index(CommandeRepository $commandeRepository): Response
    {
        // Commandes en attente et en préparation
        $commandesEnAttente = $commandeRepository->findBy(
            ['statut' => 'en_attente'],
            ['createdAt' => 'ASC']
        );
        
        $commandesEnPreparation = $commandeRepository->findBy(
            ['statut' => 'en_preparation'],
            ['createdAt' => 'ASC']
        );
        
        $commandesPretes = $commandeRepository->findBy(
            ['statut' => 'prete'],
            ['createdAt' => 'ASC']
        );

        return $this->render('cuisine/index.html.twig', [
            'commandesEnAttente' => $commandesEnAttente,
            'commandesEnPreparation' => $commandesEnPreparation,
            'commandesPretes' => $commandesPretes,
        ]);
    }
    #[Route('/marquer-servie/{id}', name: 'app_cuisine_marquer_servie', methods: ['POST'])]
public function marquerServie(
    int $id,
    CommandeRepository $commandeRepository,
    EntityManagerInterface $entityManager
): Response {
    $commande = $commandeRepository->find($id);
    
    if ($commande && $commande->getStatut() === 'prete') {
        $commande->setStatut('servie');
        $entityManager->flush();
        
        $this->addFlash('success', 'Commande #' . $commande->getId() . ' marquée comme servie!');
    }

    return $this->redirectToRoute('app_cuisine_index');
}

    #[Route('/demarrer-preparation/{id}', name: 'app_cuisine_demarrer_preparation', methods: ['POST'])]
    public function demarrerPreparation(
        int $id,
        CommandeRepository $commandeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $commande = $commandeRepository->find($id);
        
        if ($commande && $commande->getStatut() === 'en_attente') {
            $commande->setStatut('en_preparation');
            $entityManager->flush();
            
            $this->addFlash('success', 'Préparation démarrée pour la commande #' . $commande->getId());
        }

        return $this->redirectToRoute('app_cuisine_index');
    }

    #[Route('/marquer-pret/{id}', name: 'app_cuisine_marquer_pret', methods: ['POST'])]
    public function marquerPret(
        int $id,
        CommandeRepository $commandeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $commande = $commandeRepository->find($id);
        
        if ($commande && $commande->getStatut() === 'en_preparation') {
            $commande->setStatut('prete');
            
            // Marquer toutes les lignes comme prêtes
            foreach ($commande->getLigneCommandes() as $ligne) {
                $ligne->setStatut('pret');
            }
            
            $entityManager->flush();
            
            $this->addFlash('success', 'Commande #' . $commande->getId() . ' marquée comme prête!');
        }

        return $this->redirectToRoute('app_cuisine_index');
    }

    #[Route('/ligne/{id}/changer-statut', name: 'app_cuisine_ligne_statut', methods: ['POST'])]
    public function changerStatutLigne(
        int $id,
        Request $request,
        LigneCommandeRepository $ligneRepo,
        EntityManagerInterface $entityManager
    ): Response {
        $ligne = $ligneRepo->find($id);
        $statut = $request->request->get('statut');
        
        if ($ligne && in_array($statut, ['en_attente', 'en_preparation', 'pret'])) {
            $ligne->setStatut($statut);
            $entityManager->flush();
            
            return $this->json(['success' => true, 'statut' => $statut]);
        }

        return $this->json(['success' => false], 400);
    }
}