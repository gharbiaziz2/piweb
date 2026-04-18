<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/notifications', name: 'app_notifications_')]
#[IsGranted('ROLE_USER')]
class UserNotificationController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('User not found.');
        }

        $notifications = $em->getRepository(Notification::class)->findBy(
            ['user' => $user],
            ['date_creation' => 'DESC']
        );

        foreach ($notifications as $notification) {
            if ($notification instanceof Notification && !$notification->isLu()) {
                $notification->setLu(true);
            }
        }

        $em->flush();

        return $this->render('notifications/list.html.twig', [
            'notifications' => $notifications,
        ]);
    }
}
