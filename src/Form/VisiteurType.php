<?php

namespace App\Form;

use App\Entity\Visiteur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class VisiteurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom *',
                'required' => true,
                'attr' => [
                    'maxlength' => 20,
                    'placeholder' => 'Nom du visiteur',
                    'class' => 'form-control'
                ],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom *',
                'required' => true,
                'attr' => [
                    'maxlength' => 100,
                    'placeholder' => 'Prénom du visiteur',
                    'class' => 'form-control'
                ],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Téléphone *',
                'required' => true,
                'attr' => [
                    'maxlength' => 12,
                    'placeholder' => 'Ex: 628196628',
                    'class' => 'form-control'
                ],
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut *',
                'required' => true,
                'choices' => [
                    "Parent d'élève" => 'parent',
                    'Société' => 'societe',
                    'Autres' => 'autres',
                ],
                'placeholder' => 'Sélectionnez le statut',
                'attr' => [
                    'class' => 'form-select'
                ],
            ])

            ->add('service', ChoiceType::class, [
                'label' => 'Service *',
                'required' => true,
                'choices' => [
                    'Administration' => 'administrateur',
                    'Comptabilité' => 'comptabilite',
                    'Maternelle' => 'maternelle',
                    'Primaire' => 'primaire',
                    'Collège' => 'college',
                    'Lycée' => 'lycee',
                ],
                'placeholder' => 'Sélectionnez le service',
                'attr' => [
                    'class' => 'form-select'
                ],
            ])
            ->add('motif', TextareaType::class, [
                'label' => 'Motif',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Raison de la visite',
                    'class' => 'form-control',
                    'rows' => 4
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Visiteur::class,
        ]);
    }
}
