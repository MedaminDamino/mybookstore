<?php

namespace App\Form;

use App\Entity\Address;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class CheckoutAddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Full Name',
                'attr' => [
                    'placeholder' => 'John Doe',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your full name.',
                    ]),
                    new Length([
                        'min' => 2,
                        'max' => 120,
                        'minMessage' => 'Name must be at least {{ limit }} characters.',
                        'maxMessage' => 'Name cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Phone Number (optional)',
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'placeholder' => '+216 XX XXX XXX',
                    'class' => 'form-control',
                ],
            ])
            ->add('street', TextType::class, [
                'label' => 'Street Address',
                'attr' => [
                    'placeholder' => '123 Main Street, Apartment 4B',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your street address.',
                    ]),
                    new Length([
                        'min' => 5,
                        'max' => 180,
                        'minMessage' => 'Address must be at least {{ limit }} characters.',
                        'maxMessage' => 'Address cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('city', TextType::class, [
                'label' => 'City',
                'attr' => [
                    'placeholder' => 'Tunis',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your city.',
                    ]),
                    new Length([
                        'min' => 2,
                        'max' => 80,
                        'minMessage' => 'City name must be at least {{ limit }} characters.',
                        'maxMessage' => 'City name cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('zip', TextType::class, [
                'label' => 'ZIP / Postal Code',
                'attr' => [
                    'placeholder' => '1000',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your ZIP/postal code.',
                    ]),
                    new Length([
                        'min' => 3,
                        'max' => 20,
                        'minMessage' => 'ZIP code must be at least {{ limit }} characters.',
                        'maxMessage' => 'ZIP code cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('country', CountryType::class, [
                'label' => 'Country',
                'preferred_choices' => ['TN'],
                'data' => 'TN', // Default to Tunisia
                'attr' => [
                    'class' => 'form-select',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please select your country.',
                    ]),
                ],
            ])
            ->add('label', TextType::class, [
                'label' => 'Address Label (optional)',
                'required' => false,
                'help' => 'e.g., "Home", "Office", "Work"',
                'attr' => [
                    'placeholder' => 'Home',
                    'class' => 'form-control',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Address::class,
        ]);
    }
}
