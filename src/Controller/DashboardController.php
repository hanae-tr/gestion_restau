<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Repository\PlatRepository;
use App\Repository\TableRestaurantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard')]
    public function index(
        CommandeRepository $commandeRepo,
        TableRestaurantRepository $tableRepo,
        PlatRepository $platRepo
    ): Response {
        $user = $this->getUser();
        
        // Statistiques
        $commandesEnCours = $commandeRepo->count([
            'statut' => ['en_attente', 'en_preparation', 'prete']
        ]);
        
        $commandesAujourdhui = $commandeRepo->createQueryBuilder('c')
            ->where('c.createdAt >= :today')
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->getQuery()
            ->getResult();
        
        $chiffreAffairesJour = 0;
           foreach ($commandesAujourdhui as $commande) {
            if ($commande->getStatut() === 'payee') {  // ✅ Correct
              $chiffreAffairesJour += floatval($commande->getTotal());
            }
        }
        
        $tablesOccupees = $tableRepo->count(['statut' => 'occupee']);
        $totalTables = $tableRepo->count([]);
        
        // Dernières commandes
        $dernieresCommandes = $commandeRepo->findBy(
            [],
            ['createdAt' => 'DESC'],
            10
        );
        
        // Commandes en préparation pour la cuisine
        $commandesPreparation = $commandeRepo->findBy(
            ['statut' => 'en_preparation'],
            ['createdAt' => 'ASC']
        );

        return $this->render('dashboard/index.html.twig', [
            'commandesEnCours' => $commandesEnCours,
            'commandesAujourdhui' => count($commandesAujourdhui),
            'chiffreAffairesJour' => $chiffreAffairesJour,
            'tablesOccupees' => $tablesOccupees,
            'totalTables' => $totalTables,
            'dernieresCommandes' => $dernieresCommandes,
            'commandesPreparation' => $commandesPreparation,
        ]);
    }
}