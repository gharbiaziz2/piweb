<?php

namespace App\Controller;

use App\Entity\ForumComment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/comment')]
#[IsGranted('ROLE_ADMIN')]
class AdminCommentController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/{commentId<\d+>}/edit', name: 'admin_comment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $commentId, ValidatorInterface $validator): Response
    {
        $comment = $this->em->getRepository(ForumComment::class)->find($commentId);
        
        if (!$comment) {
            throw $this->createNotFoundException('Comment not found');
        }

        $errors = [];
        $forumId = $comment->getForum()->getIdForum();

        if ($request->isMethod('POST')) {
            $contenu = $request->request->get('contenu');
            $comment->setContenu($contenu);
            
            // Validate the comment entity
            $validationErrors = $validator->validate($comment);
            
            if (count($validationErrors) > 0) {
                foreach ($validationErrors as $error) {
                    $errors[$error->getPropertyPath()] = $error->getMessage();
                }
            } else {
                $this->em->flush();
                $this->addFlash('success', 'Comment updated successfully!');
                return $this->redirectToRoute('admin_forum_index');
            }
        }

        return $this->render('admin/comment/edit.html.twig', [
            'comment' => $comment,
            'forumId' => $forumId,
            'errors' => $errors,
        ]);
    }

    #[Route('/{commentId<\d+>}/delete', name: 'admin_comment_delete', methods: ['POST'])]
    public function delete(Request $request, int $commentId): Response
    {
        $comment = $this->em->getRepository(ForumComment::class)->find($commentId);
        
        if (!$comment) {
            throw $this->createNotFoundException('Comment not found');
        }

        // Verify CSRF token
        if (!$this->isCsrfTokenValid('delete_comment_' . $commentId, $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token');
            return $this->redirectToRoute('admin_forum_index');
        }

        $forumId = $comment->getForum()->getIdForum();

        // Delete related reactions first
        $reactions = $comment->getReactions();
        foreach ($reactions as $reaction) {
            $this->em->remove($reaction);
        }

        $this->em->remove($comment);
        $this->em->flush();

        $this->addFlash('success', 'Comment deleted successfully!');
        return $this->redirectToRoute('admin_forum_index');
    }
}
