<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Form\CommandeType;
use App\Repository\CommandeRepository;
use App\Repository\PlatRepository;
use App\Repository\TableRestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/commande')]
class CommandeController extends AbstractController
{
    #[Route('/', name: 'app_commande_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        return $this->render('commande/index.html.twig', [
            'commandes' => $commandeRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_commande_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        TableRestaurantRepository $tableRepo
    ): Response {
        $commande = new Commande();
        $commande->setServeur($this->getUser());
        
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $commande->calculerTotal();
            
            // Mettre à jour le statut de la table
            $table = $commande->getTableRestaurant();
            $table->setStatut('occupee');
            
            $entityManager->persist($commande);
            $entityManager->flush();

            $this->addFlash('success', 'Commande créée avec succès!');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        return $this->render('commande/new.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    #[Route('/prise-commande', name: 'app_commande_prise', methods: ['GET', 'POST'])]
    public function priseCommande(
        Request $request,
        EntityManagerInterface $entityManager,
        TableRestaurantRepository $tableRepo,
        PlatRepository $platRepo
    ): Response {
        $tableId = $request->query->get('table');
        $table = $tableId ? $tableRepo->find($tableId) : null;

        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            
            $commande = new Commande();
            $commande->setServeur($this->getUser());
            $commande->setTableRestaurant($tableRepo->find($data['table_id']));
            $commande->setNotes($data['notes'] ?? null);

            foreach ($data['plats'] as $platId => $platData) {
                if (isset($platData['quantite']) && $platData['quantite'] > 0) {
                    $plat = $platRepo->find($platId);
                    
                    $ligne = new LigneCommande();
                    $ligne->setPlat($plat);
                    $ligne->setQuantite((int)$platData['quantite']);
                    $ligne->setRemarque($platData['remarque'] ?? null);
                    
                    $commande->addLigneCommande($ligne);
                }
            }

            if (count($commande->getLigneCommandes()) > 0) {
                $commande->calculerTotal();
                $commande->getTableRestaurant()->setStatut('occupee');
                
                $entityManager->persist($commande);
                $entityManager->flush();

                $this->addFlash('success', 'Commande enregistrée avec succès!');
                return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
            } else {
                $this->addFlash('error', 'Veuillez sélectionner au moins un plat!');
            }
        }

        $tables = $tableRepo->findBy(['statut' => 'libre']);
        $plats = $platRepo->findBy(['disponible' => true]);
        
        // Grouper les plats par catégorie
        $platsParCategorie = [];
        foreach ($plats as $plat) {
            $categorie = $plat->getCategorie()->getNom();
            if (!isset($platsParCategorie[$categorie])) {
                $platsParCategorie[$categorie] = [];
            }
            $platsParCategorie[$categorie][] = $plat;
        }

        return $this->render('commande/prise_commande.html.twig', [
            'tables' => $tables,
            'platsParCategorie' => $platsParCategorie,
            'selectedTable' => $table,
        ]);
    }

    #[Route('/{id}', name: 'app_commande_show', methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('commande/show.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_commande_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Commande $commande, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $commande->calculerTotal();
            $entityManager->flush();

            $this->addFlash('success', 'Commande modifiée avec succès!');
            return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
        }

        return $this->render('commande/edit.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/changer-statut/{statut}', name: 'app_commande_changer_statut', methods: ['POST'])]
    public function changerStatut(
        Commande $commande,
        string $statut,
        EntityManagerInterface $entityManager
    ): Response {
        $statutsValides = ['en_attente', 'en_preparation', 'prete', 'servie', 'payee'];
        
        if (in_array($statut, $statutsValides)) {
            $commande->setStatut($statut);
            
            // Si la commande est payée, libérer la table
            if ($statut === 'payee') {
                $commande->getTableRestaurant()->setStatut('libre');
            }
            
            $entityManager->flush();
            
            $this->addFlash('success', 'Statut de la commande mis à jour!');
        }

        return $this->redirectToRoute('app_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}', name: 'app_commande_delete', methods: ['POST'])]
    public function delete(Request $request, Commande $commande, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$commande->getId(), $request->request->get('_token'))) {
            // Libérer la table
            $commande->getTableRestaurant()->setStatut('libre');
            
            $entityManager->remove($commande);
            $entityManager->flush();
            
            $this->addFlash('success', 'Commande supprimée avec succès!');
        }

        return $this->redirectToRoute('app_commande_index', [], Response::HTTP_SEE_OTHER);
    }
}