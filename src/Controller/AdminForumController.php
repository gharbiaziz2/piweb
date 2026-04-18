<?php

namespace App\Controller;

use App\Entity\Forum;
use App\Entity\ForumComment;
use App\Entity\Voyage;
use App\Form\AdminForumType;
use App\Form\AdminForumEditType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/forum')]
#[IsGranted('ROLE_ADMIN')]
class AdminForumController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('', name: 'admin_forum_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = $request->query->getInt('page', 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');

        // Build QueryBuilder with filters
        $qb = $this->em->createQueryBuilder()
            ->select('f', 'u', 'v')
            ->from(Forum::class, 'f')
            ->leftJoin('f.user', 'u')
            ->leftJoin('f.voyage', 'v');
        
        if ($search) {
            $qb->andWhere('LOWER(f.titre) LIKE LOWER(:search) OR LOWER(f.contenu) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('f.date_envoi', 'ASC');
        } else {
            $qb->orderBy('f.date_envoi', 'DESC');
        }
        
        $qb->setFirstResult($offset)->setMaxResults($limit);
        $forums = $qb->getQuery()->getResult();

        // Fetch comments with LEFT JOIN to handle deleted users gracefully
        $commentRepository = $this->em->getRepository(ForumComment::class);
        $qb = $commentRepository->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->leftJoin('c.forum', 'f')
            ->addSelect('u', 'f')
            ->orderBy('c.date_creation', 'DESC')
            ->setMaxResults(20);
        
        $comments = $qb->getQuery()->getResult();

        // Get total count for pagination
        $countQb = $this->em->createQueryBuilder()
            ->select('COUNT(f.id_forum)')
            ->from(Forum::class, 'f');
        
        if ($search) {
            $countQb->andWhere('LOWER(f.titre) LIKE LOWER(:search) OR LOWER(f.contenu) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        $total = (int) $countQb->getQuery()->getSingleScalarResult();
        $totalPages = ceil($total / $limit);

        return $this->render('admin/forum/index.html.twig', [
            'forums' => $forums,
            'comments' => $comments,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'sort' => $sort,
            'route' => 'admin_forum_index',
        ]);
    }

    #[Route('/create', name: 'admin_forum_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $forum = new Forum();
        $form = $this->createForm(AdminForumType::class, $forum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set the current user as the forum author
            $forum->setUser($this->getUser());
            $forum->setDateEnvoi(new \DateTime());
            // Set voyage relationship (form submits as EntityType)
            if ($form->get('voyage')->getData()) {
                $forum->setVoyage($form->get('voyage')->getData());
            }

            $this->em->persist($forum);
            $this->em->flush();

            $this->addFlash('success', 'Forum created successfully!');
            return $this->redirectToRoute('admin_forum_index');
        }

        return $this->render('admin/forum/create.html.twig', [
            'form' => $form->createView(),
            'route' => 'admin_forum_index',
        ]);
    }

    #[Route('/{forumId<\d+>}/edit', name: 'admin_forum_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $forumId): Response
    {
        $forum = $this->em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            throw $this->createNotFoundException('Forum not found');
        }

        // Use the edit form type which doesn't include voyage
        $form = $this->createForm(AdminForumEditType::class, $forum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Update the entity with form data
            $this->em->persist($forum);
            $this->em->flush();
            $this->addFlash('success', 'Forum updated successfully!');
            return $this->redirectToRoute('admin_forum_index');
        }

        return $this->render('admin/forum/edit.html.twig', [
            'forum' => $forum,
            'form' => $form->createView(),
            'route' => 'admin_forum_index',
        ]);
    }

    #[Route('/{forumId<\d+>}/delete', name: 'admin_forum_delete', methods: ['POST'])]
    public function delete(Request $request, int $forumId): Response
    {
        $forum = $this->em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            $this->addFlash('error', 'Forum not found');
            return $this->redirectToRoute('admin_forum_index');
        }

        // Verify CSRF token
        $tokenKey = 'delete_forum_' . $forumId;
        $token = $request->request->get('_token');
        
        if (!$this->isCsrfTokenValid($tokenKey, $token)) {
            $this->addFlash('error', 'Invalid security token. Please try again.');
            return $this->redirectToRoute('admin_forum_index');
        }

        // Delete related comments first
        $comments = $forum->getComments();
        foreach ($comments as $comment) {
            $this->em->remove($comment);
        }

        $this->em->remove($forum);
        $this->em->flush();

        $this->addFlash('success', 'Forum deleted successfully!');
        return $this->redirectToRoute('admin_forum_index');
    }

    #[Route('/{forumId<\d+>}/toggle-status', name: 'admin_forum_toggle_status', methods: ['POST'])]
    public function toggleStatus(Request $request, int $forumId): Response
    {
        $forum = $this->em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            $this->addFlash('error', 'Forum not found');
            return $this->redirectToRoute('admin_forum_index');
        }

        $tokenKey = 'toggle_status_' . $forumId;
        $token = $request->request->get('_token');
        
        if (!$this->isCsrfTokenValid($tokenKey, $token)) {
            $this->addFlash('error', 'Invalid security token. Please try again.');
            return $this->redirectToRoute('admin_forum_index');
        }

        $currentStatus = $forum->getStatus();
        $newStatus = $currentStatus === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $forum->setStatus($newStatus);

        $this->em->flush();

        $statusText = $newStatus === 'ACTIVE' ? 'activated' : 'deactivated';
        $this->addFlash('success', 'Forum ' . $statusText . ' successfully!');
        return $this->redirectToRoute('admin_forum_index');
    }
}
