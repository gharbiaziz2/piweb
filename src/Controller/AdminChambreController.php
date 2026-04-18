<?php

namespace App\Controller;

use App\Entity\Hotel;
use App\Entity\HotelChambre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/hotels/{hotelId<\d+>}/chambres', name: 'admin_chambres_')]
class AdminChambreController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(
        int $hotelId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        // Build QueryBuilder with filters
        $qb = $em->createQueryBuilder()
            ->select('c')
            ->from(HotelChambre::class, 'c')
            ->where('c.hotel = :hotel')
            ->setParameter('hotel', $hotel);
        
        if ($search) {
            $qb->andWhere('LOWER(c.type_chambre) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('c.id_chambre', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('c.id_chambre', 'DESC');
        } else {
            $qb->orderBy('c.type_chambre', 'ASC');
        }
        
        $chambres = $qb->getQuery()->getResult();
        
        return $this->render('admin/chambres/list.html.twig', [
            'hotel' => $hotel,
            'chambres' => $chambres,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(
        int $hotelId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                $chambre = new HotelChambre();
                
                $chambre->setNumeroChambre($request->request->get('numero_chambre') ?? '');
                $chambre->setTypeChambre($request->request->get('type_chambre') ?? '');
                $chambre->setPrixChambre($request->request->get('prix_chambre') ?? '0.00');
                $chambre->setDescription($request->request->get('description'));
                $chambre->setDisponible($request->request->get('disponible') ? true : false);
                $chambre->setHotel($hotel);
                
                // Handle image upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/chambres';
                    
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    $filename = uniqid('chambre_') . '.' . $imageFile->getClientOriginalExtension();
                    $imageFile->move($uploadsDir, $filename);
                    $chambre->setImage('/uploads/chambres/' . $filename);
                }
                
                // Validate
                $validationErrors = $validator->validate($chambre);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }
                    
                    return $this->render('admin/chambres/create.html.twig', [
                        'hotel' => $hotel,
                        'errors' => $errors
                    ]);
                }
                
                $em->persist($chambre);
                $em->flush();
                
                $this->addFlash('success', 'Chambre créée avec succès!');
                return $this->redirectToRoute('admin_chambres_list', ['hotelId' => $hotelId]);
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la création: ' . $e->getMessage());
            }
        }
        
        return $this->render('admin/chambres/create.html.twig', [
            'hotel' => $hotel,
            'errors' => $errors
        ]);
    }

    #[Route('/{chambreId<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        int $hotelId,
        int $chambreId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        $chambre = $em->getRepository(HotelChambre::class)->find($chambreId);
        
        if (!$chambre || $chambre->getHotel()->getIdHotel() !== $hotelId) {
            throw $this->createNotFoundException('Chambre introuvable');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                $chambre->setNumeroChambre($request->request->get('numero_chambre') ?? $chambre->getNumeroChambre());
                $chambre->setTypeChambre($request->request->get('type_chambre') ?? $chambre->getTypeChambre());
                $chambre->setPrixChambre($request->request->get('prix_chambre') ?? $chambre->getPrixChambre());
                $chambre->setDescription($request->request->get('description'));
                $chambre->setDisponible($request->request->get('disponible') ? true : false);
                
                // Handle image upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/chambres';
                    
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Delete old image if exists
                    if ($chambre->getImage()) {
                        $oldImagePath = $this->getParameter('kernel.project_dir') . '/public' . $chambre->getImage();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                    
                    $filename = uniqid('chambre_') . '.' . $imageFile->getClientOriginalExtension();
                    $imageFile->move($uploadsDir, $filename);
                    $chambre->setImage('/uploads/chambres/' . $filename);
                }
                
                // Validate
                $validationErrors = $validator->validate($chambre);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }
                    
                    return $this->render('admin/chambres/edit.html.twig', [
                        'hotel' => $hotel,
                        'chambre' => $chambre,
                        'errors' => $errors
                    ]);
                }
                
                $em->flush();
                $this->addFlash('success', 'Chambre mise à jour avec succès!');
                return $this->redirectToRoute('admin_chambres_list', ['hotelId' => $hotelId]);
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
            }
        }
        
        return $this->render('admin/chambres/edit.html.twig', [
            'hotel' => $hotel,
            'chambre' => $chambre,
            'errors' => $errors
        ]);
    }

    #[Route('/{chambreId<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        int $hotelId,
        int $chambreId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        $chambre = $em->getRepository(HotelChambre::class)->find($chambreId);
        
        if (!$chambre || $chambre->getHotel()->getIdHotel() !== $hotelId) {
            throw $this->createNotFoundException('Chambre introuvable');
        }
        
        // Delete image if exists
        if ($chambre->getImage()) {
            $imagePath = $this->getParameter('kernel.project_dir') . '/public' . $chambre->getImage();
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        $em->remove($chambre);
        $em->flush();
        
        $this->addFlash('success', 'Chambre supprimée avec succès!');
        return $this->redirectToRoute('admin_chambres_list', ['hotelId' => $hotelId]);
    }

    #[Route('/{chambreId<\d+>}', name: 'show', methods: ['GET'])]
    public function show(
        int $hotelId,
        int $chambreId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        $chambre = $em->getRepository(HotelChambre::class)->find($chambreId);
        
        if (!$chambre || $chambre->getHotel()->getIdHotel() !== $hotelId) {
            throw $this->createNotFoundException('Chambre introuvable');
        }
        
        return $this->render('admin/chambres/show.html.twig', [
            'hotel' => $hotel,
            'chambre' => $chambre,
        ]);
    }
}
