<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\Voyage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/activites', name: 'admin_activites_')]
#[IsGranted('ROLE_ADMIN')]
class AdminActiviteController extends AbstractController
{
    #[Route('', name: 'list')]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', 'newest');
        
        // Build query dynamically
        $qb = $em->getRepository(Activite::class)->createQueryBuilder('a');
        
        // Filter by search term (nom, description)
        if (!empty($search)) {
            $qb->andWhere('a.nom LIKE :search OR a.description LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort
        if ($sort === 'oldest') {
            $qb->orderBy('a.date_activite', 'ASC');
        } else {
            // Default to newest
            $qb->orderBy('a.date_activite', 'DESC');
        }
        
        $activites = $qb->getQuery()->getResult();
        
        return $this->render('admin/activites/list.html.twig', [
            'activites' => $activites,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                $nom = $request->request->get('nom');
                $description = $request->request->get('description');
                $prix = $request->request->get('prix');
                $duree = $request->request->get('duree');
                $dateActiviteStr = $request->request->get('date_activite');
                $latitude = $request->request->get('latitude');
                $longitude = $request->request->get('longitude');
                $voyageIds = (array)($request->request->get('voyages') ?? []);
                
                // Validate inputs
                if (empty($nom) || strlen($nom) < 3) {
                    $errors['nom'] = 'Activity name is required and must be at least 3 characters';
                }
                if (empty($prix) || !is_numeric($prix)) {
                    $errors['prix'] = 'Valid price is required';
                }
                if (empty($duree) || !is_numeric($duree) || $duree < 1) {
                    $errors['duree'] = 'Duration must be at least 1 minute';
                }
                
                if (empty($errors)) {
                    $activite = new Activite();
                    $activite->setNom($nom);
                    $activite->setDescription($description);
                    $activite->setPrix($prix);
                    $activite->setDuree((int)$duree);
                    
                    if (!empty($dateActiviteStr)) {
                        $activite->setDateActivite(new \DateTime($dateActiviteStr));
                    }
                    
                    if (!empty($latitude)) {
                        $activite->setLatitude((float)$latitude);
                    }
                    if (!empty($longitude)) {
                        $activite->setLongitude((float)$longitude);
                    }
                    
                    // Handle image upload
                    $photo = $request->files->get('photo');
                    if ($photo) {
                        if (!is_dir('uploads/activites')) {
                            mkdir('uploads/activites', 0755, true);
                        }
                        $filename = uniqid() . '.' . $photo->guessExtension();
                        $photo->move('uploads/activites', $filename);
                        $activite->setPhoto('uploads/activites/' . $filename);
                    }
                    
                    // Add voyages
                    foreach ($voyageIds as $voyageId) {
                        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                        if ($voyage) {
                            $activite->addVoyage($voyage);
                        }
                    }
                    
                    // Validate
                    $validationErrors = $validator->validate($activite);
                    if (count($validationErrors) > 0) {
                        foreach ($validationErrors as $error) {
                            $errors[$error->getPropertyPath()] = $error->getMessage();
                        }
                    } else {
                        $em->persist($activite);
                        $em->flush();
                        
                        $this->addFlash('success', 'Activity created successfully!');
                        return $this->redirectToRoute('admin_activites_list');
                    }
                }
                
            } catch (\Exception $e) {
                $errors['general'] = 'Error creating activity: ' . $e->getMessage();
            }
        }
        
        $voyages = $em->getRepository(Voyage::class)->findAll();
        
        return $this->render('admin/activites/create.html.twig', [
            'errors' => $errors,
            'voyages' => $voyages,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $activite = $em->getRepository(Activite::class)->find($id);
        
        if (!$activite) {
            throw $this->createNotFoundException('Activity not found');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                $nom = $request->request->get('nom');
                $description = $request->request->get('description');
                $prix = $request->request->get('prix');
                $duree = $request->request->get('duree');
                $dateActiviteStr = $request->request->get('date_activite');
                $latitude = $request->request->get('latitude');
                $longitude = $request->request->get('longitude');
                $voyageIds = (array)($request->request->get('voyages') ?? []);
                
                // Validate inputs
                if (empty($nom) || strlen($nom) < 3) {
                    $errors['nom'] = 'Activity name is required and must be at least 3 characters';
                }
                if (empty($prix) || !is_numeric($prix)) {
                    $errors['prix'] = 'Valid price is required';
                }
                if (empty($duree) || !is_numeric($duree) || $duree < 1) {
                    $errors['duree'] = 'Duration must be at least 1 minute';
                }
                
                if (empty($errors)) {
                    $activite->setNom($nom);
                    $activite->setDescription($description);
                    $activite->setPrix($prix);
                    $activite->setDuree((int)$duree);
                    
                    if (!empty($dateActiviteStr)) {
                        $activite->setDateActivite(new \DateTime($dateActiviteStr));
                    }
                    
                    if (!empty($latitude)) {
                        $activite->setLatitude((float)$latitude);
                    }
                    if (!empty($longitude)) {
                        $activite->setLongitude((float)$longitude);
                    }
                    
                    // Handle image upload
                    $photo = $request->files->get('photo');
                    if ($photo) {
                        // Delete old photo if exists
                        if ($activite->getPhoto() && file_exists($activite->getPhoto())) {
                            unlink($activite->getPhoto());
                        }
                        
                        if (!is_dir('uploads/activites')) {
                            mkdir('uploads/activites', 0755, true);
                        }
                        $filename = uniqid() . '.' . $photo->guessExtension();
                        $photo->move('uploads/activites', $filename);
                        $activite->setPhoto('uploads/activites/' . $filename);
                    }
                    
                    // Update voyages
                    foreach ($activite->getVoyages() as $voyage) {
                        $activite->removeVoyage($voyage);
                    }
                    
                    foreach ($voyageIds as $voyageId) {
                        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                        if ($voyage) {
                            $activite->addVoyage($voyage);
                        }
                    }
                    
                    // Validate
                    $validationErrors = $validator->validate($activite);
                    if (count($validationErrors) > 0) {
                        foreach ($validationErrors as $error) {
                            $errors[$error->getPropertyPath()] = $error->getMessage();
                        }
                    } else {
                        $em->flush();
                        
                        $this->addFlash('success', 'Activity updated successfully!');
                        return $this->redirectToRoute('admin_activites_list');
                    }
                }
                
            } catch (\Exception $e) {
                $errors['general'] = 'Error updating activity: ' . $e->getMessage();
            }
        }
        
        $voyages = $em->getRepository(Voyage::class)->findAll();
        $selectedVoyageIds = $activite->getVoyages()->map(fn($v) => $v->getIdVoyage())->toArray();
        
        return $this->render('admin/activites/edit.html.twig', [
            'activite' => $activite,
            'errors' => $errors,
            'voyages' => $voyages,
            'selectedVoyageIds' => $selectedVoyageIds,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete')]
    public function delete(int $id, EntityManagerInterface $em): Response
    {
        $activite = $em->getRepository(Activite::class)->find($id);
        
        if (!$activite) {
            throw $this->createNotFoundException('Activity not found');
        }
        
        // Delete photo if exists
        if ($activite->getPhoto() && file_exists($activite->getPhoto())) {
            unlink($activite->getPhoto());
        }
        
        $em->remove($activite);
        $em->flush();
        
        $this->addFlash('success', 'Activity deleted successfully!');
        return $this->redirectToRoute('admin_activites_list');
    }
}
