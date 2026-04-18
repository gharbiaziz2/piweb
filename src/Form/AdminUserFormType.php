<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminUserFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $editMode = $options['edit_mode'] ?? false;

        $builder
            ->add('firstName', TextType::class, [
                'label' => 'First Name',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'First name',
                ]
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Last Name',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Last name',
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Email address',
                ]
            ])
            ->add('password', PasswordType::class, [
                'label' => $editMode ? 'Password (leave blank to keep current)' : 'Password',
                'required' => !$editMode,
                'empty_data' => '',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Password (min 6 characters)',
                ]
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Phone Number',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Phone number',
                ]
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Address',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Address',
                ]
            ])
            ->add('bio', TextType::class, [
                'label' => 'Bio',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Bio',
                ]
            ])
            ->add('role', ChoiceType::class, [
                'label' => 'Role',
                'required' => true,
                'choices' => [
                    'Client' => 'CLIENT',
                    'Tour Guide' => 'GUIDE_TOURISTIQUE',
                    'Admin' => 'ADMIN',
                ],
                'attr' => [
                    'class' => 'form-control',
                ]
            ])

            ->add('statut', ChoiceType::class, [
                'label' => 'Status',
                'required' => true,
                'choices' => [
                    'Active' => 'ACTIVE',
                    'Inactive' => 'INACTIVE',
                    'Banned' => 'BANNED',
                ],
                'attr' => [
                    'class' => 'form-control',
                ]
            ])
            ->add('save', SubmitType::class, [
                'label' => $editMode ? 'Update User' : 'Create User',
                'attr' => [
                    'class' => 'btn btn-primary',
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'edit_mode' => false,
        ]);
    }
}
