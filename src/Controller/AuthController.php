<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\LoginFormType;
use App\Form\SignupFormType;
use App\Service\GoogleOAuthService;
use App\Service\PasswordResetMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthController extends AbstractController
{
    #[Route('/login', name: 'auth_login')]
    public function login(Request $request, AuthenticationUtils $authenticationUtils): Response
    {
        // If user is already logged in, redirect to home
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // Get login errors if any
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        $form = $this->createForm(LoginFormType::class);
        $form->handleRequest($request);

        return $this->render('auth/login.html.twig', [
            'form' => $form->createView(),
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/register', name: 'auth_register')]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ): Response
    {
        // If user is already logged in, redirect to home
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(SignupFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Validate the user data
            $errors = $validator->validate($user);
            
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
                return $this->render('auth/register.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            // Check if email already exists
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
            if ($existingUser) {
                $this->addFlash('error', 'This email is already registered.');
                return $this->render('auth/register.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            // Hash the password
            $user->setPassword(
                $passwordHasher->hashPassword($user, $user->getPassword())
            );

            // Save user to database
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Registration successful! Please log in.');
            return $this->redirectToRoute('auth_login');
        }

        return $this->render('auth/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/logout', name: 'auth_logout')]
    public function logout(): Response
    {
        // This method can be blank - it will be intercepted by the logout key on your firewall
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route('/reset-password', name: 'auth_reset_password')]
    public function resetPassword(
        Request $request,
        EntityManagerInterface $entityManager,
        PasswordResetMailer $passwordResetMailer,
    ): Response
    {
        if ($request->isMethod('POST')) {
            $email = mb_strtolower(trim((string) $request->request->get('email', '')));

            if ($email !== '') {
                $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

                if ($user instanceof User) {
                    $token = bin2hex(random_bytes(32));
                    $expiresAt = new \DateTimeImmutable('+1 hour');

                    $user->setResetPasswordToken($token);
                    $user->setResetPasswordExpiresAt($expiresAt);

                    $entityManager->persist($user);
                    $entityManager->flush();

                    $resetUrl = $this->generateUrl('auth_reset_password_token', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

                    try {
                        $passwordResetMailer->sendResetLink($user, $resetUrl);
                    } catch (\Throwable) {
                        $this->addFlash('error', 'Unable to send reset email right now.');
                        return $this->redirectToRoute('auth_reset_password');
                    }
                }
            }

            $this->addFlash('success', 'If the email exists, a reset link has been sent.');
            return $this->redirectToRoute('auth_login');
        }

        return $this->render('auth/reset-password.html.twig', [
            'token' => null,
            'showPasswordForm' => false,
        ]);
    }

    #[Route('/reset-password/{token}', name: 'auth_reset_password_token')]
    public function resetPasswordWithToken(
        string $token,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $user = $entityManager->getRepository(User::class)->findOneBy(['reset_password_token' => $token]);

        $isValidToken = $user instanceof User
            && $user->getResetPasswordToken() !== null
            && $user->getResetPasswordExpiresAt() instanceof \DateTimeInterface
            && $user->getResetPasswordExpiresAt() >= new \DateTimeImmutable();

        if (!$isValidToken) {
            $this->addFlash('error', 'This reset link is invalid or expired.');
            return $this->redirectToRoute('auth_reset_password');
        }

        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password', '');
            $passwordConfirm = (string) $request->request->get('password_confirm', '');

            if (mb_strlen($password) < 6) {
                $this->addFlash('error', 'Password must be at least 6 characters.');
            } elseif ($password !== $passwordConfirm) {
                $this->addFlash('error', 'Password confirmation does not match.');
            } else {
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                $user->setResetPasswordToken(null);
                $user->setResetPasswordExpiresAt(null);

                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Your password has been reset. You can now log in.');
                return $this->redirectToRoute('auth_login');
            }
        }

        return $this->render('auth/reset-password.html.twig', [
            'token' => $token,
            'showPasswordForm' => true,
        ]);
    }

    #[Route('/auth/google/start', name: 'auth_google_start')]
    public function googleStart(Request $request, GoogleOAuthService $googleOAuthService): Response
    {
        if (!$googleOAuthService->isConfigured()) {
            $this->addFlash('error', 'Google sign-in is not configured yet.');
            return $this->redirectToRoute('auth_login');
        }

        $state = bin2hex(random_bytes(32));
        $request->getSession()->set('google_oauth_state', $state);

        $redirectUri = $this->generateUrl('auth_google_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);

        return new RedirectResponse($googleOAuthService->buildAuthorizationUrl($redirectUri, $state));
    }

    #[Route('/auth/google/callback', name: 'auth_google_callback')]
    public function googleCallback(
        Request $request,
        GoogleOAuthService $googleOAuthService,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
    ): Response {
        $expectedState = (string) $request->getSession()->get('google_oauth_state', '');
        $providedState = (string) $request->query->get('state', '');
        $authorizationCode = (string) $request->query->get('code', '');
        $oauthError = (string) $request->query->get('error', '');

        $request->getSession()->remove('google_oauth_state');

        if ($oauthError !== '') {
            $this->addFlash('error', 'Google sign-in was cancelled or failed.');
            return $this->redirectToRoute('auth_login');
        }

        if ($expectedState === '' || !hash_equals($expectedState, $providedState) || $authorizationCode === '') {
            $this->addFlash('error', 'Invalid Google authentication state.');
            return $this->redirectToRoute('auth_login');
        }

        try {
            $redirectUri = $this->generateUrl('auth_google_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
            $profile = $googleOAuthService->fetchUserProfile($authorizationCode, $redirectUri);
        } catch (\Throwable) {
            $this->addFlash('error', 'Unable to authenticate with Google right now.');
            return $this->redirectToRoute('auth_login');
        }

        $googleId = trim((string) ($profile['sub'] ?? ''));
        $email = mb_strtolower(trim((string) ($profile['email'] ?? '')));

        if ($googleId === '' || $email === '') {
            $this->addFlash('error', 'Google did not return enough account information.');
            return $this->redirectToRoute('auth_login');
        }

        $user = $entityManager->getRepository(User::class)->findOneBy(['google_id' => $googleId]);
        if (!$user instanceof User) {
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        }

        if (!$user instanceof User) {
            $user = new User();
            $user->setEmail($email);
            $user->setPassword($passwordHasher->hashPassword($user, bin2hex(random_bytes(32))));
            $user->setRole('CLIENT');
            $user->setStatut('ACTIVE');
        }

        $givenName = trim((string) ($profile['given_name'] ?? ''));
        $familyName = trim((string) ($profile['family_name'] ?? ''));
        $fullName = trim((string) ($profile['name'] ?? ''));
        $picture = trim((string) ($profile['picture'] ?? ''));

        if ($givenName === '' && $fullName !== '') {
            $parts = preg_split('/\s+/', $fullName) ?: [];
            $givenName = trim((string) ($parts[0] ?? 'Google'));
            $familyName = trim((string) implode(' ', array_slice($parts, 1)));
        }

        $user->setFirstName($givenName !== '' ? $givenName : 'Google');
        $user->setLastName($familyName !== '' ? $familyName : 'User');
        $user->setGoogleId($googleId);
        $user->setGoogleAvatar($picture !== '' ? $picture : null);
        if ($picture !== '') {
            $user->setPhoto($picture);
        }

        if (strtoupper(trim($user->getStatut())) === 'BANNED' || $user->getBadWordCount() > 2) {
            $this->addFlash('error', 'Account has been banned.');
            return $this->redirectToRoute('auth_login');
        }

        $entityManager->persist($user);
        $entityManager->flush();

        return $security->login($user, 'form_login', 'main') ?? $this->redirectToRoute('app_home');
    }
}
