<?php
// src/DataFixtures/AppFixtures.php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Categorie;
use App\Entity\Plat;
use App\Entity\TableRestaurant;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Création des utilisateurs
        $admin = new User();
        $admin->setEmail('admin@restau.com');
        $admin->setNom('Admin');
        $admin->setPrenom('Super');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $serveur = new User();
        $serveur->setEmail('serveur@restau.com');
        $serveur->setNom('Serveur');
        $serveur->setPrenom('Mohamed');
        $serveur->setRoles(['ROLE_USER']);
        $serveur->setPassword($this->passwordHasher->hashPassword($serveur, 'serveur123'));
        $manager->persist($serveur);

        // Création des catégories
        $categories = [
            'Entrées' => 'Nos délicieuses entrées pour bien commencer',
            'Plats principaux' => 'Nos plats traditionnels marocains',
            'Grillades' => 'Viandes et poissons grillés',
            'Desserts' => 'Douceurs et pâtisseries marocaines',
            'Boissons' => 'Boissons chaudes et froides'
        ];

        $categoriesEntities = [];
        foreach ($categories as $nom => $description) {
            $categorie = new Categorie();
            $categorie->setNom($nom);
            $categorie->setDescription($description);
            $manager->persist($categorie);
            $categoriesEntities[$nom] = $categorie;
        }

        // Création des plats
        $plats = [
            ['nom' => 'Salade Marocaine', 'categorie' => 'Entrées', 'prix' => '25.00', 'description' => 'Tomates, concombres, poivrons, oignons'],
            ['nom' => 'Zaalouk', 'categorie' => 'Entrées', 'prix' => '30.00', 'description' => 'Caviar d\'aubergines aux tomates'],
            ['nom' => 'Harira', 'categorie' => 'Entrées', 'prix' => '20.00', 'description' => 'Soupe traditionnelle marocaine'],
            ['nom' => 'Briouates', 'categorie' => 'Entrées', 'prix' => '35.00', 'description' => 'Feuilletés à la viande hachée'],
            
            ['nom' => 'Couscous Royal', 'categorie' => 'Plats principaux', 'prix' => '90.00', 'description' => 'Couscous avec viandes et légumes'],
            ['nom' => 'Tajine Agneau', 'categorie' => 'Plats principaux', 'prix' => '85.00', 'description' => 'Tajine d\'agneau aux pruneaux'],
            ['nom' => 'Tajine Poulet', 'categorie' => 'Plats principaux', 'prix' => '75.00', 'description' => 'Tajine de poulet aux olives et citron'],
            ['nom' => 'Pastilla', 'categorie' => 'Plats principaux', 'prix' => '95.00', 'description' => 'Feuilleté sucré-salé au pigeon'],
            ['nom' => 'Rfissa', 'categorie' => 'Plats principaux', 'prix' => '80.00', 'description' => 'Crêpes aux lentilles et poulet'],
            
            ['nom' => 'Brochettes Kefta', 'categorie' => 'Grillades', 'prix' => '70.00', 'description' => 'Brochettes de viande hachée épicée'],
            ['nom' => 'Brochettes Agneau', 'categorie' => 'Grillades', 'prix' => '85.00', 'description' => 'Brochettes d\'agneau mariné'],
            ['nom' => 'Poulet Grillé', 'categorie' => 'Grillades', 'prix' => '65.00', 'description' => 'Demi-poulet grillé aux épices'],
            ['nom' => 'Poisson Grillé', 'categorie' => 'Grillades', 'prix' => '90.00', 'description' => 'Poisson du jour grillé'],
            
            ['nom' => 'Cornes de Gazelle', 'categorie' => 'Desserts', 'prix' => '40.00', 'description' => 'Pâtisserie aux amandes'],
            ['nom' => 'Chebakia', 'categorie' => 'Desserts', 'prix' => '35.00', 'description' => 'Gâteau au miel et sésame'],
            ['nom' => 'Salade de fruits', 'categorie' => 'Desserts', 'prix' => '30.00', 'description' => 'Fruits frais de saison'],
            ['nom' => 'Crème caramel', 'categorie' => 'Desserts', 'prix' => '25.00', 'description' => 'Dessert maison'],
            
            ['nom' => 'Thé à la menthe', 'categorie' => 'Boissons', 'prix' => '10.00', 'description' => 'Thé marocain traditionnel'],
            ['nom' => 'Café', 'categorie' => 'Boissons', 'prix' => '12.00', 'description' => 'Café espresso ou noisette'],
            ['nom' => 'Jus d\'orange', 'categorie' => 'Boissons', 'prix' => '15.00', 'description' => 'Jus d\'orange fraîchement pressé'],
            ['nom' => 'Coca Cola', 'categorie' => 'Boissons', 'prix' => '12.00', 'description' => 'Boisson gazeuse'],
        ];

        foreach ($plats as $platData) {
            $plat = new Plat();
            $plat->setNom($platData['nom']);
            $plat->setDescription($platData['description']);
            $plat->setPrix($platData['prix']);
            $plat->setCategorie($categoriesEntities[$platData['categorie']]);
            $plat->setDisponible(true);
            $manager->persist($plat);
        }

        // Création des tables
        for ($i = 1; $i <= 20; $i++) {
            $table = new TableRestaurant();
            $table->setNumero($i);
            $table->setCapacite(rand(2, 8));
            $table->setStatut('libre');
            $manager->persist($table);
        }

        $manager->flush();
    }
}