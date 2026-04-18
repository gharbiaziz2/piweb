<?php

namespace App\Form;

use App\Entity\Forum;
use App\Entity\Voyage;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class AdminForumType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Forum Title',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter forum title...'
                ],
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Forum title is required.',
                    ]),
                    new Assert\Length([
                        'min' => 3,
                        'max' => 255,
                        'minMessage' => 'Title must be at least {{ limit }} characters.',
                        'maxMessage' => 'Title must not exceed {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('contenu', TextareaType::class, [
                'label' => 'Forum Content',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 8,
                    'placeholder' => 'Write your forum post here...'
                ],
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Forum content is required.',
                    ]),
                    new Assert\Length([
                        'min' => 10,
                        'max' => 5000,
                        'minMessage' => 'Content must be at least {{ limit }} characters.',
                        'maxMessage' => 'Content must not exceed {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('voyage', EntityType::class, [
                'label' => 'Trip/Voyage',
                'class' => Voyage::class,
                'choice_label' => 'typeVoyage',
                'placeholder' => '-- Select a trip --',
                'attr' => [
                    'class' => 'form-control',
                ],
                'required' => true,
                'constraints' => [
                    new Assert\NotNull([
                        'message' => 'Please select a trip.',
                    ]),
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'Active' => 'ACTIVE',
                    'Inactive' => 'INACTIVE',
                    'Archived' => 'ARCHIVED',
                ],
                'attr' => [
                    'class' => 'form-control',
                ],
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Status is required.',
                    ]),
                    new Assert\Choice([
                        'choices' => ['ACTIVE', 'INACTIVE', 'ARCHIVED'],
                        'message' => 'Please select a valid status.',
                    ]),
                ],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Create Forum',
                'attr' => ['class' => 'btn btn-primary']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Forum::class,
        ]);
    }
}
