<?php

namespace App\Controller;

use App\Entity\Destination;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/destinations')]
#[IsGranted('ROLE_ADMIN')]
class AdminDestinationController extends AbstractController
{
    /**
     * List all destinations
     */
    #[Route('', name: 'admin_destinations_list', methods: ['GET'])]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        // Build QueryBuilder with filters
        $qb = $em->createQueryBuilder()
            ->select('d')
            ->from(Destination::class, 'd');
        
        if ($search) {
            $qb->andWhere('LOWER(d.pays_depart) LIKE LOWER(:search) OR LOWER(d.pays_arrivee) LIKE LOWER(:search) OR LOWER(d.description) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('d.id_destination', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('d.id_destination', 'DESC');
        } else {
            $qb->orderBy('d.pays_depart', 'ASC');
        }
        
        $destinations = $qb->getQuery()->getResult();

        return $this->render('admin/destinations/list.html.twig', [
            'destinations' => $destinations,
            'route' => 'admin_destinations_list',
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Create a new destination
     */
    #[Route('/create', name: 'admin_destinations_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $destination = new Destination();
        $errors = [];

        if ($request->isMethod('POST')) {
            try {
                $destination->setPaysDepart($request->request->get('paysDepart') ?? '');
                $destination->setPaysArrivee($request->request->get('paysArrivee') ?? '');
                
                if ($request->request->has('description') && !empty($request->request->get('description'))) {
                    $destination->setDescription($request->request->get('description'));
                }

                // Validate the destination entity
                $validationErrors = $validator->validate($destination);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $propertyPath = $error->getPropertyPath();
                        // Convert snake_case to camelCase for Twig
                        $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                        $errors[$camelCasePath] = $error->getMessage();
                    }

                    return $this->render('admin/destinations/create.html.twig', [
                        'destination' => $destination,
                        'errors' => $errors,
                    ]);
                }

                // Save the destination
                $em->persist($destination);
                $em->flush();

                $this->addFlash('success', 'Destination créée avec succès!');
                return $this->redirectToRoute('admin_destinations_list');
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la création: ' . $e->getMessage();
                
                return $this->render('admin/destinations/create.html.twig', [
                    'destination' => $destination,
                    'errors' => $errors,
                ]);
            }
        }

        return $this->render('admin/destinations/create.html.twig', [
            'destination' => $destination,
            'errors' => [],
        ]);
    }

    /**
     * Edit a destination
     */
    #[Route('/{destinationId<\d+>}/edit', name: 'admin_destinations_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $destinationId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $destination = $em->getRepository(Destination::class)->find($destinationId);

        if (!$destination) {
            throw $this->createNotFoundException('Destination not found');
        }

        $errors = [];

        if ($request->isMethod('POST')) {
            try {
                $destination->setPaysDepart($request->request->get('paysDepart') ?? $destination->getPaysDepart());
                $destination->setPaysArrivee($request->request->get('paysArrivee') ?? $destination->getPaysArrivee());
                
                if ($request->request->has('description') && !empty($request->request->get('description'))) {
                    $destination->setDescription($request->request->get('description'));
                }

                // Validate the destination entity
                $validationErrors = $validator->validate($destination);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $propertyPath = $error->getPropertyPath();
                        // Convert snake_case to camelCase for Twig
                        $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                        $errors[$camelCasePath] = $error->getMessage();
                    }

                    return $this->render('admin/destinations/edit.html.twig', [
                        'destination' => $destination,
                        'errors' => $errors,
                    ]);
                }

                // Save the destination
                $em->persist($destination);
                $em->flush();

                $this->addFlash('success', 'Destination mise à jour avec succès!');
                return $this->redirectToRoute('admin_destinations_list');
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la mise à jour: ' . $e->getMessage();
                
                return $this->render('admin/destinations/edit.html.twig', [
                    'destination' => $destination,
                    'errors' => $errors,
                ]);
            }
        }

        return $this->render('admin/destinations/edit.html.twig', [
            'destination' => $destination,
            'errors' => [],
        ]);
    }

    /**
     * View destination details
     */
    #[Route('/{destinationId<\d+>}', name: 'admin_destinations_show', methods: ['GET'])]
    public function show(int $destinationId, EntityManagerInterface $em): Response
    {
        $destination = $em->getRepository(Destination::class)->find($destinationId);

        if (!$destination) {
            throw $this->createNotFoundException('Destination not found');
        }

        return $this->render('admin/destinations/show.html.twig', [
            'destination' => $destination,
        ]);
    }

    /**
     * Delete a destination
     */
    #[Route('/{destinationId<\d+>}/delete', name: 'admin_destinations_delete', methods: ['POST'])]
    public function delete(
        int $destinationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $destination = $em->getRepository(Destination::class)->find($destinationId);

        if (!$destination) {
            throw $this->createNotFoundException('Destination not found');
        }

        // Remove the destination
        $em->remove($destination);
        $em->flush();

        $this->addFlash('success', 'Destination supprimée avec succès!');
        return $this->redirectToRoute('admin_destinations_list');
    }
}
