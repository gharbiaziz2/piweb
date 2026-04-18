<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AdminUserFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/users-management')]
#[IsGranted('ROLE_ADMIN')]
class UserAdminController extends AbstractController
{
    #[Route('/', name: 'admin_users_list')]
    public function list(EntityManagerInterface $entityManager): Response
    {
        $users = $entityManager->getRepository(User::class)->findAll();
        
        return $this->render('admin/users/list.html.twig', [
            'users' => $users,
            'route' => 'admin_users',
        ]);
    }

    #[Route('/create', name: 'admin_users_create')]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ): Response
    {
        $user = new User();
        $form = $this->createForm(AdminUserFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Validate the user
            $errors = $validator->validate($user);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
                return $this->render('admin/users/create.html.twig', [
                    'form' => $form->createView(),
                    'route' => 'admin_users',
                ]);
            }

            // Check if email already exists
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
            if ($existingUser) {
                $this->addFlash('error', 'This email is already registered.');
                return $this->render('admin/users/create.html.twig', [
                    'form' => $form->createView(),
                    'route' => 'admin_users',
                ]);
            }

            // Hash the password
            $user->setPassword(
                $passwordHasher->hashPassword($user, $user->getPassword())
            );

            // Save user to database
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'User created successfully!');
            return $this->redirectToRoute('admin_users_list');
        }

        return $this->render('admin/users/create.html.twig', [
            'form' => $form->createView(),
            'route' => 'admin_users',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_users_edit')]
    public function edit(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ): Response
    {
        $form = $this->createForm(AdminUserFormType::class, $user, ['edit_mode' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Validate the user
            $errors = $validator->validate($user);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
                return $this->render('admin/users/edit.html.twig', [
                    'form' => $form->createView(),
                    'user' => $user,
                    'route' => 'admin_users',
                ]);
            }

            // Check if email already exists (exclude current user)
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                $this->addFlash('error', 'This email is already in use by another user.');
                return $this->render('admin/users/edit.html.twig', [
                    'form' => $form->createView(),
                    'user' => $user,
                    'route' => 'admin_users',
                ]);
            }

            // Hash password if changed
            if ($form->get('password')->getData()) {
                $user->setPassword(
                    $passwordHasher->hashPassword($user, $form->get('password')->getData())
                );
            }

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'User updated successfully!');
            return $this->redirectToRoute('admin_users_list');
        }

        return $this->render('admin/users/edit.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
            'route' => 'admin_users',
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_users_delete')]
    public function delete(
        User $user,
        EntityManagerInterface $entityManager,
        Request $request
    ): Response
    {
        // Prevent deleting the current user
        if ($this->getUser()->getId() === $user->getId()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('admin_users_list');
        }

        // Check for CSRF token
        if ($this->isCsrfTokenValid('delete-user-' . $user->getId(), $request->request->get('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
            
            $this->addFlash('success', 'User deleted successfully!');
        } else {
            $this->addFlash('error', 'Invalid security token.');
        }

        return $this->redirectToRoute('admin_users_list');
    }
}
