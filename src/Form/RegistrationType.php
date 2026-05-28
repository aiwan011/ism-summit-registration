<?php

namespace App\Form;

use App\Entity\Registration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\NotBlank;

class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', ChoiceType::class, [
                'choices' => [
                    '(none)' => '',
                    'Dr.' => 'Dr.',
                    'Prof.' => 'Prof.',
                    'Prof. Dr.' => 'Prof. Dr.',
                ],
                'required' => false,
                'label' => 'Academic Title',
                'placeholder' => false,
            ])
            ->add('firstName', TextType::class, [
                'label' => 'First Name',
                'attr' => ['placeholder' => 'Your first name'],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Last Name',
                'attr' => ['placeholder' => 'Your last name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email Address',
                'attr' => ['placeholder' => 'your.email@example.com'],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Phone Number',
                'required' => false,
                'attr' => ['placeholder' => '+49 ...'],
            ])
            ->add('company', TextType::class, [
                'label' => 'Company / Organization',
                'required' => false,
                'attr' => ['placeholder' => 'Your company name'],
            ])
            ->add('jobTitle', TextType::class, [
                'label' => 'Job Title / Position',
                'required' => false,
                'attr' => ['placeholder' => 'e.g. Data Scientist'],
            ])
            ->add('mealPreference', ChoiceType::class, [
                'label' => 'Meal Preference',
                'choices' => [
                    'Standard' => Registration::MEAL_STANDARD,
                    'Vegan' => Registration::MEAL_VEGAN,
                    'Vegetarian' => Registration::MEAL_VEGETARIAN,
                    'Gluten-free' => Registration::MEAL_GLUTEN_FREE,
                    'Halal' => Registration::MEAL_HALAL,
                ],
                'expanded' => true,
                'multiple' => false,
            ])
            ->add('dietaryNotes', TextareaType::class, [
                'label' => 'Additional Dietary Notes',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Any allergies or additional dietary requirements...'],
            ])
            ->add('specialRequirements', TextareaType::class, [
                'label' => 'Special Requirements / Accessibility Needs',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'e.g. wheelchair access, hearing loop...'],
            ])
            ->add('newsletterConsent', CheckboxType::class, [
                'label' => 'I agree to receive news and updates from ISM about future events and the Data Science Institute.',
                'required' => false,
                'mapped' => true,
            ])
            ->add('dataProtectionConsent', CheckboxType::class, [
                'label' => 'I have read and agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>.',
                'label_html' => true,
                'required' => true,
                'mapped' => true,
                'constraints' => [
                    new IsTrue(['message' => 'You must agree to the privacy policy to register.']),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Registration::class,
        ]);
    }
}
