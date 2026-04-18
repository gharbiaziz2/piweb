<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Voyage;
use App\Service\VoyageDiscountService;
use App\Service\VoyageOfferMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/notifications')]
#[IsGranted('ROLE_ADMIN')]
class AdminNotificationController extends AbstractController
{
    #[Route('', name: 'admin_notifications_list', methods: ['GET'])]
    public function list(EntityManagerInterface $em, VoyageDiscountService $voyageDiscountService): Response
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            throw $this->createAccessDeniedException('Admin introuvable.');
        }

        $voyageDiscountService->ensureAdminNotifications($em);

        $notifications = $em->getRepository(Notification::class)->findBy(
            ['user' => $admin],
            ['date_creation' => 'DESC']
        );

        $items = [];

        foreach ($notifications as $notification) {
            if (!$notification->isLu()) {
                $notification->setLu(true);
            }

            $voyageId = $voyageDiscountService->extractVoyageIdFromNotification($notification->getMessage());
            $voyage = $voyageId ? $em->getRepository(Voyage::class)->find($voyageId) : null;

            $items[] = [
                'notification' => $notification,
                'voyage' => $voyage,
                'pricing' => $voyage instanceof Voyage ? $voyageDiscountService->getPricingDetails($voyage) : null,
                'isOffer' => $voyage instanceof Voyage,
                'isSuggestion' => str_contains($notification->getMessage(), 'Nouvelle suggestion de voyage'),
            ];
        }

        $em->flush();

        return $this->render('admin/notifications/list.html.twig', [
            'items' => $items,
            'route' => 'admin_notifications_list',
        ]);
    }

    #[Route('/{notificationId<\d+>}/send-offer', name: 'admin_notifications_send_offer', methods: ['POST'])]
    public function sendOffer(
        int $notificationId,
        Request $request,
        EntityManagerInterface $em,
        VoyageDiscountService $voyageDiscountService,
        VoyageOfferMailer $voyageOfferMailer
    ): Response {
        if (!$this->isCsrfTokenValid('send_offer_' . $notificationId, (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_notifications_list');
        }

        $admin = $this->getUser();
        if (!$admin instanceof User) {
            throw $this->createAccessDeniedException('Admin introuvable.');
        }

        $notification = $em->getRepository(Notification::class)->find($notificationId);

        if (!$notification instanceof Notification || $notification->getUser()->getId() !== $admin->getId()) {
            throw $this->createNotFoundException('Notification introuvable.');
        }

        $voyageId = $voyageDiscountService->extractVoyageIdFromNotification($notification->getMessage());
        if ($voyageId === null) {
            $this->addFlash('error', 'Cette notification ne contient pas d offre voyage.');
            return $this->redirectToRoute('admin_notifications_list');
        }

        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
        if (!$voyage instanceof Voyage) {
            throw $this->createNotFoundException('Voyage introuvable.');
        }

        $pricing = $voyageDiscountService->getPricingDetails($voyage);
        if (!$pricing['hasDiscount']) {
            $this->addFlash('error', 'Cette offre n est plus active.');
            return $this->redirectToRoute('admin_notifications_list');
        }

        $users = $em->getRepository(User::class)->findBy(['statut' => 'ACTIVE']);
        $sentCount = $voyageOfferMailer->sendOfferToUsers($voyage, $users);

        $notification->setLu(true);
        $em->flush();

        $this->addFlash('success', sprintf('Email d offre envoye a %d utilisateur(s).', $sentCount));

        return $this->redirectToRoute('admin_notifications_list');
    }
}
