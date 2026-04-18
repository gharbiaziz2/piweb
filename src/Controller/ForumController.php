<?php

namespace App\Controller;

use App\Entity\Forum;
use App\Entity\ForumComment;
use App\Entity\ForumReaction;
use App\Entity\ForumReactionComment;
use App\Entity\Voyage;
use App\Form\ForumType;
use App\Form\ForumCommentType;
use App\Service\BadWordModerationService;
use App\Service\TranslationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/forum')]
#[IsGranted('ROLE_USER')]
class ForumController extends AbstractController
{
    #[Route('/translate-text', name: 'app_forum_translate_text', methods: ['POST'])]
    public function translateText(Request $request, TranslationService $translationService): JsonResponse
    {
        $text = trim((string) $request->request->get('text', ''));
        $targetLanguage = strtolower(trim((string) $request->request->get('target', 'en')));
        $sourceLanguage = strtolower(trim((string) $request->request->get('source', 'auto')));

        if ($text === '') {
            return new JsonResponse(['error' => 'Text is required.'], Response::HTTP_BAD_REQUEST);
        }

        $translatedText = $translationService->translate($text, $targetLanguage, $sourceLanguage);

        return new JsonResponse([
            'translatedText' => $translatedText,
            'targetLanguage' => $targetLanguage,
        ]);
    }

    /**
     * Forum overview - redirect to voyages or show recent posts
     */
    #[Route('', name: 'app_forum', methods: ['GET'])]
    #[Route('/index', name: 'app_forums', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        // Get recent forum posts from all voyages
        $recentForums = $em->getRepository(Forum::class)->findBy(
            [],
            ['date_envoi' => 'DESC'],
            10
        );

        return $this->render('forum/index.html.twig', [
            'recentForums' => $recentForums,
        ]);
    }

    /**
     * Redirect to forum creation page
     */
    #[Route('/new', name: 'app_forum_new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->redirectToRoute('app_forum_create_new');
    }

    /**
     * Create a new forum post (standalone form with voyage selector)
     */
    #[Route('/create', name: 'app_forum_create_new', methods: ['GET', 'POST'])]
    public function createNewForum(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        BadWordModerationService $badWordModerationService
    ): Response {
        // Ensure user is logged in
        if (!$this->getUser()) {
            $this->addFlash('error', 'You must be logged in to create a forum post');
            return $this->redirectToRoute('app_login');
        }

        // Fetch all voyages from the database
        $voyages = $em->getRepository(Voyage::class)->findAll();
        
        $forum = new Forum();
        $form = $this->createForm(ForumType::class, $forum);
        $form->handleRequest($request);

        $errorMessage = null;
        $tripError = null;
        $voyageId = $request->request->get('voyage_id');

        if ($form->isSubmitted()) {
            // Validate trip selection server-side (required)
            if (!$voyageId || !is_numeric($voyageId)) {
                $tripError = 'Please select a trip.';
            } else {
                // Verify voyage exists
                $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                if (!$voyage) {
                    $tripError = 'Please select a valid trip.';
                } elseif ($form->isValid()) {
                    $moderation = $badWordModerationService->analyzeAndSanction(
                        $user = $this->getUser(),
                        trim((string) $forum->getTitre() . ' ' . (string) $forum->getContenu()),
                        $em
                    );
                    if ($moderation['hasProfanity']) {
                        if ($moderation['banned']) {
                            $request->getSession()->clear();
                            $this->addFlash('error', 'Do not insult anymore. Your account has been banned.');
                            return $this->redirectToRoute('auth_login');
                        }

                        $this->addFlash('error', sprintf('English bad words are not allowed. Warning %d/3.', $moderation['warningCount']));
                        return $this->redirectToRoute('app_forum_create_new');
                    }

                    // All validations passed - save forum
                    $forum->setUser($user);
                    $forum->setVoyage($voyage);
                    $forum->setDateEnvoi(new \DateTime());
                    $forum->setStatus('ACTIVE');

                    $em->persist($forum);
                    $em->flush();

                    $this->addFlash('success', 'Forum post created successfully!');
                    return $this->redirectToRoute('app_forum_show', ['forumId' => $forum->getIdForum()]);
                }
            }
        }

        $queryVoyageId = $request->query->get('voyage_id');
        return $this->render('forum/create.html.twig', [
            'form' => $form->createView(),
            'voyages' => $voyages,
            'voyageId' => $voyageId ?: $queryVoyageId,
            'tripError' => $tripError,
        ]);
    }


    /**
     * List all forum posts for a specific voyage
     */
    #[Route('/voyage/{voyageId<\d+>}', name: 'app_forum_list', methods: ['GET'])]
    public function list(int $voyageId, EntityManagerInterface $em): Response
    {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $forums = $em->getRepository(Forum::class)->findBy(
            ['voyage' => $voyage],
            ['date_envoi' => 'DESC']
        );

        return $this->render('forum/list.html.twig', [
            'forums' => $forums,
            'voyageId' => $voyageId,
        ]);
    }

    /**
     * Display a single forum post with comments
     */
    #[Route('/{forumId<\d+>}', name: 'app_forum_show', methods: ['GET', 'POST'])]
    public function show(
        int $forumId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        BadWordModerationService $badWordModerationService
    ): Response {
        // Ensure user is logged in
        if (!$this->getUser()) {
            $this->addFlash('error', 'You must be logged in to view forums');
            return $this->redirectToRoute('app_login');
        }

        $forum = $em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            throw $this->createNotFoundException('Forum post not found');
        }

        $comment = new ForumComment();
        $form = $this->createForm(ForumCommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $validator->validate($comment);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            } else {
                $user = $this->getUser();
                if (!$user) {
                    $this->addFlash('error', 'You must be logged in to post a comment');
                    return $this->redirectToRoute('app_login');
                }

                $moderation = $badWordModerationService->analyzeAndSanction($user, $comment->getContenu(), $em);
                if ($moderation['hasProfanity']) {
                    if ($moderation['banned']) {
                        $request->getSession()->clear();
                        $this->addFlash('error', 'Do not insult anymore. Your account has been banned.');
                        return $this->redirectToRoute('auth_login');
                    }

                    $this->addFlash('error', sprintf('English bad words are not allowed. Warning %d/3.', $moderation['warningCount']));
                    return $this->redirectToRoute('app_forum_show', ['forumId' => $forumId]);
                }
                
                $comment->setForum($forum);
                $comment->setUser($user);
                $comment->setDateCreation(new \DateTime());

                $em->persist($comment);
                $em->flush();

                $this->addFlash('success', 'Comment posted successfully!');
                return $this->redirectToRoute('app_forum_show', ['forumId' => $forumId]);
            }
        }

        $comments = $em->getRepository(ForumComment::class)->findBy(
            ['forum' => $forum],
            ['date_creation' => 'DESC']
        );

        return $this->render('forum/show.html.twig', [
            'forum' => $forum,
            'comments' => $comments,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Create a new forum post
     */
    #[Route('/create/{voyageId<\d+>}', name: 'app_forum_create', methods: ['GET', 'POST'])]
    public function create(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        BadWordModerationService $badWordModerationService
    ): Response {
        // Ensure user is logged in
        if (!$this->getUser()) {
            $this->addFlash('error', 'You must be logged in to create a forum post');
            return $this->redirectToRoute('app_login');
        }

        $forum = new Forum();
        $form = $this->createForm(ForumType::class, $forum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $validator->validate($forum);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            } else {
                // Fetch the voyage
                $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                if (!$voyage) {
                    $this->addFlash('error', 'The selected voyage no longer exists.');
                    return $this->redirectToRoute('app_forum');
                }

                $user = $this->getUser();
                $moderation = $badWordModerationService->analyzeAndSanction(
                    $user,
                    trim((string) $forum->getTitre() . ' ' . (string) $forum->getContenu()),
                    $em
                );
                if ($moderation['hasProfanity']) {
                    if ($moderation['banned']) {
                        $request->getSession()->clear();
                        $this->addFlash('error', 'Do not insult anymore. Your account has been banned.');
                        return $this->redirectToRoute('auth_login');
                    }

                    $this->addFlash('error', sprintf('English bad words are not allowed. Warning %d/3.', $moderation['warningCount']));
                    return $this->redirectToRoute('app_forum_create', ['voyageId' => $voyageId]);
                }

                $forum->setUser($user);
                $forum->setVoyage($voyage);
                $forum->setDateEnvoi(new \DateTime());

                $em->persist($forum);
                $em->flush();

                $this->addFlash('success', 'Forum post created successfully!');
                return $this->redirectToRoute('app_forum_list', ['voyageId' => $voyageId]);
            }
        }

        return $this->render('forum/create.html.twig', [
            'form' => $form->createView(),
            'voyageId' => $voyageId,
        ]);
    }

    /**
     * Edit a forum post (only owner or admin)
     */
    #[Route('/{forumId<\d+>}/edit', name: 'app_forum_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $forumId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $forum = $em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            throw $this->createNotFoundException('Forum post not found');
        }

        // Check if user is owner or admin
        if ($forum->getIdUser() !== $this->getUser()->getId() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot edit this post');
        }

        $form = $this->createForm(ForumType::class, $forum);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $validator->validate($forum);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            } else {
                $em->flush();
                $this->addFlash('success', 'Forum post updated successfully!');
                return $this->redirectToRoute('app_forum_show', ['forumId' => $forumId]);
            }
        }

        return $this->render('forum/edit.html.twig', [
            'form' => $form->createView(),
            'forum' => $forum,
        ]);
    }

    /**
     * Delete a forum post (only owner or admin)
     */
    #[Route('/{forumId<\d+>}/delete', name: 'app_forum_delete', methods: ['POST'])]
    public function delete(
        int $forumId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $forum = $em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            throw $this->createNotFoundException('Forum post not found');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('delete-forum-' . $forumId, $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token');
            return $this->redirectToRoute('app_forum_show', ['forumId' => $forumId]);
        }

        // Check if user is owner or admin
        if ($forum->getIdUser() !== $this->getUser()->getId() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot delete this post');
        }

        $voyageId = $forum->getIdVoyage();
        $em->remove($forum);
        $em->flush();

        $this->addFlash('success', 'Forum post deleted successfully!');
        return $this->redirectToRoute('app_forum_list', ['voyageId' => $voyageId]);
    }

    /**
     * Like/Dislike a forum post (AJAX)
     */
    #[Route('/{forumId<\d+>}/react', name: 'app_forum_react', methods: ['POST'])]
    public function react(
        int $forumId,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $forum = $em->getRepository(Forum::class)->find($forumId);
        
        if (!$forum) {
            return new JsonResponse(['error' => 'Forum not found'], Response::HTTP_NOT_FOUND);
        }

        $reactionValue = (int)$request->request->get('reaction'); // 1 for like, -1 for dislike
        
        if (!in_array($reactionValue, [1, -1])) {
            return new JsonResponse(['error' => 'Invalid reaction'], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        $existingReaction = $em->getRepository(ForumReaction::class)->findOneBy([
            'forum' => $forum,
            'user' => $user
        ]);

        if ($existingReaction) {
            if ($existingReaction->getReaction() === (int)$reactionValue) {
                // Remove reaction if clicking the same button
                $em->remove($existingReaction);
            } else {
                // Update reaction
                $existingReaction->setReaction((int)$reactionValue);
            }
        } else {
            // Create new reaction
            $reaction = new ForumReaction();
            $reaction->setForum($forum);
            $reaction->setUser($user);
            $reaction->setReaction((int)$reactionValue);
            $em->persist($reaction);
        }

        $em->flush();

        return new JsonResponse([
            'likes' => $forum->getLikeCount(),
            'dislikes' => $forum->getDislikeCount(),
        ]);
    }

    /**
     * Edit a forum comment (only owner or admin)
     */
    #[Route('/comment/{commentId<\d+>}/edit', name: 'app_forum_comment_edit', methods: ['GET', 'POST'])]
    public function editComment(
        int $commentId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $comment = $em->getRepository(ForumComment::class)->find($commentId);
        
        if (!$comment) {
            throw $this->createNotFoundException('Comment not found');
        }

        // Check if user is owner or admin
        if ($comment->getUser()->getId() !== $this->getUser()->getId() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot edit this comment');
        }

        $form = $this->createForm(ForumCommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $validator->validate($comment);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            } else {
                $em->flush();
                $this->addFlash('success', 'Comment updated successfully!');
                return $this->redirectToRoute('app_forum_show', ['forumId' => $comment->getForum()->getIdForum()]);
            }
        }

        return $this->render('forum/comment_edit.html.twig', [
            'form' => $form->createView(),
            'comment' => $comment,
        ]);
    }

    /**
     * Delete a forum comment (only owner or admin)
     */
    #[Route('/comment/{commentId<\d+>}/delete', name: 'app_forum_comment_delete', methods: ['POST'])]
    public function deleteComment(
        int $commentId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $comment = $em->getRepository(ForumComment::class)->find($commentId);
        
        if (!$comment) {
            throw $this->createNotFoundException('Comment not found');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('delete-comment-' . $commentId, $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token');
            return $this->redirectToRoute('app_forum_show', ['forumId' => $comment->getForum()->getIdForum()]);
        }

        // Check if user is owner or admin
        if ($comment->getUser()->getId() !== $this->getUser()->getId() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot delete this comment');
        }

        $forumId = $comment->getForum()->getIdForum();
        $em->remove($comment);
        $em->flush();

        $this->addFlash('success', 'Comment deleted successfully!');
        return $this->redirectToRoute('app_forum_show', ['forumId' => $forumId]);
    }

    /**
     * Like/Dislike a forum comment (AJAX)
     */
    #[Route('/comment/{commentId<\d+>}/react', name: 'app_forum_comment_react', methods: ['POST'])]
    public function reactComment(
        int $commentId,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $comment = $em->getRepository(ForumComment::class)->find($commentId);
        
        if (!$comment) {
            return new JsonResponse(['error' => 'Comment not found'], Response::HTTP_NOT_FOUND);
        }

        $reactionValue = $request->request->get('reaction'); // 1 for like, -1 for dislike
        
        if (!in_array($reactionValue, [1, -1])) {
            return new JsonResponse(['error' => 'Invalid reaction'], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        $existingReaction = $em->getRepository(ForumReactionComment::class)->findOneBy([
            'comment' => $comment,
            'user' => $user
        ]);

        if ($existingReaction) {
            if ($existingReaction->getReaction() === (int)$reactionValue) {
                // Remove reaction if clicking the same button
                $em->remove($existingReaction);
            } else {
                // Update reaction
                $existingReaction->setReaction((int)$reactionValue);
            }
        } else {
            // Create new reaction
            $reaction = new ForumReactionComment();
            $reaction->setComment($comment);
            $reaction->setUser($user);
            $reaction->setReaction((int)$reactionValue);
            $em->persist($reaction);
        }

        $em->flush();

        return new JsonResponse([
            'likes' => $comment->getLikeCount(),
            'dislikes' => $comment->getDislikeCount(),
        ]);
    }
}
