<?php

namespace App\Form;

use App\Entity\Summit;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class SummitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Summit Title',
                'attr' => ['placeholder' => 'ISM Data Science Summit 2025'],
            ])
            ->add('city', TextType::class, [
                'label' => 'City',
                'attr' => ['placeholder' => 'Hamburg'],
            ])
            ->add('location', TextType::class, [
                'label' => 'Venue Name',
                'attr' => ['placeholder' => 'ISM Hamburg Campus'],
            ])
            ->add('address', TextType::class, [
                'label' => 'Full Address',
                'required' => false,
                'attr' => ['placeholder' => 'Street, Postcode City'],
            ])
            ->add('eventDate', DateType::class, [
                'label' => 'Event Date',
                'widget' => 'single_text',
            ])
            ->add('capacity', IntegerType::class, [
                'label' => 'Maximum Capacity',
                'attr' => ['min' => 1],
                'constraints' => [new Positive()],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Set as Active Summit (shown on homepage)',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Summit::class,
        ]);
    }
}
