<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

#[Route('/profile')]
#[IsGranted('ROLE_USER')]
class ProfileController extends AbstractController
{
    #[Route('/', name: 'user_profile')]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        // Build form on the fly - set data_class to null to avoid File/string mismatch
        $builder = $this->createFormBuilder(null, ['data_class' => null]);
        $this->buildProfileForm($builder);
        $form = $builder->getForm();
        
        // Manually set field values from user entity
        $form->get('firstName')->setData($user->getFirstName());
        $form->get('lastName')->setData($user->getLastName());
        $form->get('email')->setData($user->getEmail());
        $form->get('telephone')->setData($user->getTelephone());
        $form->get('adresse')->setData($user->getAdresse());
        $form->get('bio')->setData($user->getBio());

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Get form data
            $data = $form->getData();
            
            // Update user entity with form data
            $user->setFirstName($data['firstName'] ?? $user->getFirstName());
            $user->setLastName($data['lastName'] ?? $user->getLastName());
            $user->setEmail($data['email'] ?? $user->getEmail());
            $user->setTelephone($data['telephone'] ?? $user->getTelephone());
            $user->setAdresse($data['adresse'] ?? $user->getAdresse());
            $user->setBio($data['bio'] ?? $user->getBio());
            
            // Handle file upload
            $photoFile = $data['photo'] ?? null;
            if ($photoFile instanceof UploadedFile) {
                $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/profiles';
                
                // Create directory if it doesn't exist
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Generate unique filename
                $filename = uniqid() . '.' . $photoFile->guessExtension();
                $photoFile->move($uploadDir, $filename);
                
                // Store relative path
                $user->setPhoto('/uploads/profiles/' . $filename);
            }
            
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Profile updated successfully!');
            return $this->redirectToRoute('user_profile');
        }

        return $this->render('profile/profile.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/change-password', name: 'user_change_password')]
    public function changePassword(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $builder = $this->createFormBuilder();
        
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Current Password',
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Current password is required.']),
                    new Assert\Length(['min' => 6, 'minMessage' => 'Password must be at least 6 characters.']),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your current password',
                ]
            ])
            ->add('newPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'New password is required.']),
                    new Assert\Length(['min' => 6, 'minMessage' => 'Password must be at least 6 characters.']),
                ],
                'first_options' => [
                    'label' => 'New Password',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => 'Enter new password (min 6 characters)',
                    ]
                ],
                'second_options' => [
                    'label' => 'Confirm Password',
                    'attr' => [
                        'class' => 'form-control',
                        'placeholder' => 'Confirm new password',
                    ]
                ],
                'invalid_message' => 'The password fields must match.',
            ])
            ->add('change', SubmitType::class, [
                'label' => 'Change Password',
                'attr' => [
                    'class' => 'btn btn-primary',
                ]
            ])
        ;
        
        $form = $builder->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            
            // Verify current password is not empty
            $currentPassword = $data['currentPassword'] ?? '';
            if (empty($currentPassword)) {
                $this->addFlash('error', 'Current password is required.');
                return $this->redirectToRoute('user_change_password');
            }
            
            // Verify current password matches
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('error', 'Current password is incorrect.');
                return $this->redirectToRoute('user_change_password');
            }
            
            // Get new password
            $newPassword = $data['newPassword'] ?? '';
            if (empty($newPassword)) {
                $this->addFlash('error', 'New password is required.');
                return $this->redirectToRoute('user_change_password');
            }
            
            // Check password length
            if (strlen($newPassword) < 6) {
                $this->addFlash('error', 'New password must be at least 6 characters.');
                return $this->redirectToRoute('user_change_password');
            }
            
            // Update password
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Password changed successfully!');
            return $this->redirectToRoute('user_profile');
        }

        return $this->render('profile/change-password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function buildProfileForm(FormBuilderInterface $builder): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'First Name',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'First name is required.']),
                    new Assert\Length(['min' => 2, 'minMessage' => 'First name must be at least 2 characters.']),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your first name',
                    'required' => 'required',
                    'minlength' => '2',
                ]
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Last Name',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Last name is required.']),
                    new Assert\Length(['min' => 2, 'minMessage' => 'Last name must be at least 2 characters.']),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your last name',
                    'required' => 'required',
                    'minlength' => '2',
                ]
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email Address',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Email is required.']),
                    new Assert\Email(['message' => 'The email "{{ value }}" is not a valid email.']),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your email',
                    'required' => 'required',
                    'type' => 'email',
                ]
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Phone Number',
                'required' => false,
                'constraints' => [
                    new Assert\Regex([
                        'pattern' => '/^[\d\s\+\-\(\)]*$/',
                        'message' => 'Phone number is invalid.',
                    ]),
                    new Assert\Length([
                        'min' => 8,
                        'max' => 30,
                        'minMessage' => 'Phone number must be at least 8 characters.',
                        'maxMessage' => 'Phone number must not exceed 30 characters.',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your phone number',
                    'pattern' => '[\\d\\s\\+\\-\\(\\)]*',
                    'minlength' => '8',
                    'maxlength' => '30',
                    'type' => 'tel',
                ]
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Address',
                'required' => false,
                'constraints' => [
                    new Assert\Length([
                        'min' => 5,
                        'minMessage' => 'Address must be at least 5 characters.',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter your address',
                    'minlength' => '5',
                ]
            ])
            ->add('bio', TextType::class, [
                'label' => 'Bio',
                'required' => false,
                'constraints' => [
                    new Assert\Length([
                        'min' => 10,
                        'minMessage' => 'Bio must be at least 10 characters.',
                    ]),
                ],
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Tell us about yourself',
                    'minlength' => '10',
                ]
            ])
            ->add('photo', FileType::class, [
                'label' => 'Profile Photo',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/*',
                ]
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Update Profile',
                'attr' => [
                    'class' => 'btn btn-primary',
                ]
            ])
        ;
    }
}
