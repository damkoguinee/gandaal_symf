<?php

namespace App\Form;

use App\Entity\ConfigurationSms;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConfigurationSmsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('etat', ChoiceType::class, [
                'choices' => [
                    'Actif' => 'actif',
                    'Inactif' => 'inactif',
                ],
                'label' => 'État*',
                'required' => true, // Rend le champ obligatoire
                'placeholder' => 'Sélectionnez un état', // Optionnel : ajoute une option vide par défaut
            ])
            ->add('frequence', ChoiceType::class, [
                'choices' => [
                    'Chaque jour' => 'chaque_jour',
                    'Chaque semaine' => 'chaque_semaine',
                    'Chaque 2 semaines' => 'chaque_2_semaines',
                    'Chaque 3 semaines' => 'chaque_3_semaines',
                    'Chaque 4 semaines' => 'chaque_4_semaines',
                ],
                'label' => 'Fréquence',
                'required' => false, // Rend le champ obligatoire
                'placeholder' => 'Sélectionnez une fréquence', // Optionnel
            ])
            ->add('message')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConfigurationSms::class,
        ]);
    }
}
