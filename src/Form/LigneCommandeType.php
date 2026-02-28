<?php

namespace App\Form;

use App\Entity\LigneCommande;
use App\Entity\Plat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LigneCommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plat', EntityType::class, [
                'class' => Plat::class,
                'choice_label' => function(Plat $plat) {
                    return $plat->getNom() . ' - ' . $plat->getPrix() . ' DH';
                },
                'label' => 'Plat',
                'attr' => ['class' => 'form-select']
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantité',
                'attr' => ['class' => 'form-control', 'min' => 1]
            ])
            ->add('remarque', TextType::class, [
                'label' => 'Remarque',
                'required' => false,
                'attr' => ['class' => 'form-control']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LigneCommande::class,
        ]);
    }
}