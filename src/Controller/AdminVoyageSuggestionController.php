<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\VoyageSuggestion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/voyage-suggestions')]
#[IsGranted('ROLE_ADMIN')]
class AdminVoyageSuggestionController extends AbstractController
{
    #[Route('', name: 'admin_voyage_suggestions_list', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $suggestions = $em->getRepository(VoyageSuggestion::class)->findBy([], ['created_at' => 'DESC']);

        $admin = $this->getUser();
        if ($admin !== null) {
            $notifications = $em->getRepository(Notification::class)->findBy([
                'user' => $admin,
                'lu' => false,
            ]);

            foreach ($notifications as $notification) {
                if (str_contains($notification->getMessage(), 'Nouvelle suggestion de voyage')) {
                    $notification->setLu(true);
                }
            }

            $em->flush();
        }

        return $this->render('admin/voyage_suggestions/list.html.twig', [
            'suggestions' => $suggestions,
            'route' => 'admin_voyage_suggestions_list',
        ]);
    }

    #[Route('/{suggestionId<\d+>}/review', name: 'admin_voyage_suggestions_review', methods: ['POST'])]
    public function review(int $suggestionId, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('review_suggestion_' . $suggestionId, (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_voyage_suggestions_list');
        }

        $suggestion = $em->getRepository(VoyageSuggestion::class)->find($suggestionId);

        if (!$suggestion) {
            throw $this->createNotFoundException('Suggestion introuvable.');
        }

        $suggestion->setStatus('REVIEWED');
        $em->flush();

        $this->addFlash('success', 'La suggestion a ete marquee comme traitee.');

        return $this->redirectToRoute('admin_voyage_suggestions_list');
    }
}
