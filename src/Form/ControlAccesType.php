<?php

namespace App\Form;

use App\Entity\ControlAcces;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ControlAccesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateAcces', null, [
                'widget' => 'single_text',
            ])
            ->add('dateSaisie', null, [
                'widget' => 'single_text',
            ])
            ->add('promo')
            ->add('periode')
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ControlAcces::class,
        ]);
    }
}
