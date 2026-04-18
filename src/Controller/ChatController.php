<?php

namespace App\Controller;

use App\Entity\ChatMessage;
use App\Entity\User;
use App\Service\BadWordModerationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ChatController extends AbstractController
{
    #[Route('/chat', name: 'app_chat', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function userInbox(EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $admins = $em->getRepository(User::class)->findBy(['role' => 'ADMIN'], ['firstName' => 'ASC']);

        return $this->render('chat/user_inbox.html.twig', [
            'admins' => $admins,
            'route' => 'app_chat',
        ]);
    }

    #[Route('/chat/{adminId<\d+>}', name: 'app_chat_conversation', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function userConversation(int $adminId, Request $request, EntityManagerInterface $em, BadWordModerationService $badWordModerationService): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $admin = $em->getRepository(User::class)->find($adminId);

        if (!$admin instanceof User || $admin->getRole() !== 'ADMIN') {
            throw $this->createNotFoundException('Admin not found.');
        }

        if ($request->isMethod('POST')) {
            $content = trim((string) $request->request->get('content', ''));

            if ($content !== '') {
                $moderation = $badWordModerationService->analyzeAndSanction($user, $content, $em);
                if ($moderation['hasProfanity']) {
                    if ($moderation['banned']) {
                        $request->getSession()->clear();
                        $this->addFlash('error', 'Do not insult anymore. Your account has been banned.');
                        return $this->redirectToRoute('auth_login');
                    }

                    $this->addFlash('error', sprintf('English bad words are not allowed. Warning %d/3.', $moderation['warningCount']));
                    return $this->redirectToRoute('app_chat_conversation', ['adminId' => $adminId]);
                }

                $message = new ChatMessage();
                $message
                    ->setSender($user)
                    ->setRecipient($admin)
                    ->setContent($content)
                    ->setCreatedAt(new \DateTime())
                    ->setIsRead(false);

                $em->persist($message);
                $em->flush();
            }

            return $this->redirectToRoute('app_chat_conversation', ['adminId' => $adminId]);
        }

        $messages = $this->loadConversation($em, $user, $admin);
        $this->markMessagesAsRead($em, $messages, $user);

        return $this->render('chat/conversation.html.twig', [
            'currentUser' => $user,
            'otherUser' => $admin,
            'messages' => $messages,
            'backRoute' => 'app_chat',
            'backRouteParams' => [],
            'title' => 'Chat avec l admin',
        ]);
    }

    #[Route('/admin/chat', name: 'admin_chat', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminInbox(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $users = $em->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.role <> :adminRole')
            ->setParameter('adminRole', 'ADMIN')
            ->orderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('chat/admin_inbox.html.twig', [
            'users' => $users,
            'route' => 'admin_chat',
        ]);
    }

    #[Route('/admin/chat/{userId<\d+>}', name: 'admin_chat_conversation', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminConversation(int $userId, Request $request, EntityManagerInterface $em, BadWordModerationService $badWordModerationService): Response
    {
        /** @var User $admin */
        $admin = $this->getUser();
        $user = $em->getRepository(User::class)->find($userId);

        if (!$user instanceof User || $user->getRole() === 'ADMIN') {
            throw $this->createNotFoundException('User not found.');
        }

        if ($request->isMethod('POST')) {
            $content = trim((string) $request->request->get('content', ''));

            if ($content !== '') {
                $moderation = $badWordModerationService->analyzeAndSanction($admin, $content, $em);
                if ($moderation['hasProfanity']) {
                    if ($moderation['banned']) {
                        $request->getSession()->clear();
                        $this->addFlash('error', 'Do not insult anymore. Your account has been banned.');
                        return $this->redirectToRoute('auth_login');
                    }

                    $this->addFlash('error', sprintf('English bad words are not allowed. Warning %d/3.', $moderation['warningCount']));
                    return $this->redirectToRoute('admin_chat_conversation', ['userId' => $userId]);
                }

                $message = new ChatMessage();
                $message
                    ->setSender($admin)
                    ->setRecipient($user)
                    ->setContent($content)
                    ->setCreatedAt(new \DateTime())
                    ->setIsRead(false);

                $em->persist($message);
                $em->flush();
            }

            return $this->redirectToRoute('admin_chat_conversation', ['userId' => $userId]);
        }

        $messages = $this->loadConversation($em, $admin, $user);
        $this->markMessagesAsRead($em, $messages, $admin);

        return $this->render('chat/conversation.html.twig', [
            'currentUser' => $admin,
            'otherUser' => $user,
            'messages' => $messages,
            'backRoute' => 'admin_chat',
            'backRouteParams' => [],
            'title' => 'Chat avec l utilisateur',
        ]);
    }

    /**
     * @return ChatMessage[]
     */
    private function loadConversation(EntityManagerInterface $em, User $leftUser, User $rightUser): array
    {
        return $em->getRepository(ChatMessage::class)->createQueryBuilder('m')
            ->where('(m.sender = :leftUser AND m.recipient = :rightUser) OR (m.sender = :rightUser AND m.recipient = :leftUser)')
            ->setParameter('leftUser', $leftUser)
            ->setParameter('rightUser', $rightUser)
            ->orderBy('m.created_at', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param ChatMessage[] $messages
     */
    private function markMessagesAsRead(EntityManagerInterface $em, array $messages, User $reader): void
    {
        $changed = false;

        foreach ($messages as $message) {
            if ($message->getRecipient()->getId() === $reader->getId() && !$message->isRead()) {
                $message->setIsRead(true);
                $em->persist($message);
                $changed = true;
            }
        }

        if ($changed) {
            $em->flush();
        }
    }
}
