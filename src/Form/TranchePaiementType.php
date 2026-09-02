<?php

namespace App\Form;

use App\Entity\Cursus;
use App\Entity\Etablissement;
use App\Entity\TranchePaiement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class TranchePaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', ChoiceType::class, [
                "label"     => "Nom de la tranche*",
                "required"  => true,
                "choices"   => [
                    "1ère tranche" => "1ere tranche",
                    "2ème tranche" => "2eme tranche",
                    "3ème tranche" => "3eme tranche",
                    "4ème tranche" => "4eme tranche",
                    "5ème tranche" => "5eme tranche",
                ],
                "placeholder" => "Sélectionnez une tranche",
                "constraints" => [
                    new Length([
                        "max" => 100,
                        "maxMessage" => "Le nom ne doit pas dépasser 100 caractères"
                    ]),
                    new NotBlank(["message" => "Veuillez choisir une tranche"])
                ]
            ])
            ->add('cursus', EntityType::class, [
                'class' => Cursus::class,
                'choice_label' => 'nom',
                'placeholder' => 'selectionnez un cursus',
                'required' => false,
                'label' => "Cursus*"
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TranchePaiement::class,
        ]);
    }
}
