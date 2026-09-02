<?php

namespace App\Form;

use App\Entity\Cursus;
use App\Entity\Signataire;
use App\Entity\Etablissement;
use App\Entity\PersonnelActif;
use Symfony\Component\Form\AbstractType;
use App\Repository\PersonnelActifRepository;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class SignataireType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $promo = $options['promo'];
        $builder

            ->add('typeDocument', ChoiceType::class, [
                'label' => 'Ordre',
                'choices' => [
                    'Bulletin' => 'bulletin',
                    'Fiche de note' => 'fiche_note',
                ],
                'placeholder' => 'Sélectionner un document',
                'required' => true,
            ])

            
            ->add('personnel', EntityType::class, [
                'class' => PersonnelActif::class,
                 "choice_label"  =>  function (PersonnelActif $pa) {
                    return ucwords($pa->getPersonnel()->getPrenom()) . ' ' . strtoupper($pa->getPersonnel()->getNom());
                },
                "placeholder" => "Selectionner le responsable",

                'query_builder' => function (PersonnelActifRepository $personnelRep) use ($promo) {
                    return $personnelRep->createQueryBuilder('pa')
                        ->andWhere('pa.promo = (:promo)')
                        ->setParameter('promo', $promo);
                },
            ])

            ->add('role')
            ->add('ordre', ChoiceType::class, [
                'label' => 'Ordre',
                'choices' => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                ],
                'placeholder' => 'Sélectionner un document',
                'required' => true,
            ])
            
            ->add('cursus', EntityType::class, [
                'class' => Cursus::class,
                'choice_label' => 'nom',
            ])
            
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Signataire::class,
            'promo' => NULL
        ]);
    }
}
