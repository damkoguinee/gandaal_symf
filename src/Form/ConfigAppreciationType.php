<?php

namespace App\Form;

use App\Entity\ConfigAppreciation;
use App\Entity\Cursus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ConfigAppreciationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder

            // 📚 Cursus
            ->add('cursus', EntityType::class, [
                'class' => Cursus::class,
                'choice_label' => 'nom',
                'label' => 'Cursus',
                'placeholder' => '--- Choisir un cursus ---',
                'required' => true,
            ])

            // 🔢 Note minimale
            ->add('min', NumberType::class, [
                'label' => 'Note minimale',
                'required' => true,
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'step' => '0.01',
                    'min' => 0,
                    'placeholder' => 'Ex : 0',
                ],
            ])

            // 🔢 Note maximale
            ->add('max', NumberType::class, [
                'label' => 'Note maximale',
                'required' => true,
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'step' => '0.01',
                    'min' => 0,
                    'placeholder' => 'Ex : 20',
                ],
            ])

            // 🏷 Mention
            ->add('mention', TextType::class, [
                'label' => 'Mention',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Ex : Bien, Passable, Très Bien...',
                ],
            ])

            // 💬 Commentaire
            ->add('commentaire', TextType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex : Travail satisfaisant',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConfigAppreciation::class,
        ]);
    }
}
