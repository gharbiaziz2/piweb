<?php

namespace App\Controller;

use App\Entity\Hotel;
use App\Entity\ReservationChambre;
use App\Entity\HotelChambre;
use App\Entity\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/hotels', name: 'admin_hotels_')]
class AdminHotelController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        // Build QueryBuilder with filters
        $qb = $em->createQueryBuilder()
            ->select('h')
            ->from(Hotel::class, 'h');
        
        if ($search) {
            $qb->andWhere('LOWER(h.nom) LIKE LOWER(:search) OR LOWER(h.pays) LIKE LOWER(:search) OR LOWER(h.ville) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('h.id_hotel', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('h.id_hotel', 'DESC');
        } else {
            $qb->orderBy('h.nom', 'ASC');
        }
        
        $hotels = $qb->getQuery()->getResult();
        
        return $this->render('admin/hotels/list.html.twig', [
            'hotels' => $hotels,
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
                $hotel = new Hotel();
                
                $hotel->setNom($request->request->get('nom') ?? '');
                $hotel->setPays($request->request->get('pays') ?? '');
                $hotel->setVille($request->request->get('ville') ?? '');
                $hotel->setPrixNuit($request->request->get('prix_nuit') ?? '0.00');
                $hotel->setDescription($request->request->get('description'));
                
                // Handle image upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/hotels';
                    
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    $filename = uniqid('hotel_') . '.' . $imageFile->getClientOriginalExtension();
                    $imageFile->move($uploadsDir, $filename);
                    $hotel->setImage('/uploads/hotels/' . $filename);
                }
                
                // Validate
                $validationErrors = $validator->validate($hotel);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }
                    
                    return $this->render('admin/hotels/create.html.twig', ['errors' => $errors]);
                }
                
                $em->persist($hotel);
                $em->flush();
                
                $this->addFlash('success', 'Hôtel créé avec succès!');
                return $this->redirectToRoute('admin_hotels_list');
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la création: ' . $e->getMessage());
            }
        }
        
        return $this->render('admin/hotels/create.html.twig', ['errors' => $errors]);
    }

    #[Route('/{hotelId<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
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
                $hotel->setNom($request->request->get('nom') ?? $hotel->getNom());
                $hotel->setPays($request->request->get('pays') ?? $hotel->getPays());
                $hotel->setVille($request->request->get('ville') ?? $hotel->getVille());
                $hotel->setPrixNuit($request->request->get('prix_nuit') ?? $hotel->getPrixNuit());
                $hotel->setDescription($request->request->get('description'));
                
                // Handle image upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/hotels';
                    
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Delete old image if exists
                    if ($hotel->getImage()) {
                        $oldImagePath = $this->getParameter('kernel.project_dir') . '/public' . $hotel->getImage();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                    
                    $filename = uniqid('hotel_') . '.' . $imageFile->getClientOriginalExtension();
                    $imageFile->move($uploadsDir, $filename);
                    $hotel->setImage('/uploads/hotels/' . $filename);
                }
                
                // Validate
                $validationErrors = $validator->validate($hotel);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }
                    
                    return $this->render('admin/hotels/edit.html.twig', [
                        'hotel' => $hotel,
                        'errors' => $errors
                    ]);
                }
                
                $em->flush();
                $this->addFlash('success', 'Hôtel mis à jour avec succès!');
                return $this->redirectToRoute('admin_hotels_list');
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
            }
        }
        
        return $this->render('admin/hotels/edit.html.twig', [
            'hotel' => $hotel,
            'errors' => $errors
        ]);
    }

    #[Route('/{hotelId<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        int $hotelId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        // Delete image if exists
        if ($hotel->getImage()) {
            $imagePath = $this->getParameter('kernel.project_dir') . '/public' . $hotel->getImage();
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        $em->remove($hotel);
        $em->flush();
        
        $this->addFlash('success', 'Hôtel supprimé avec succès!');
        return $this->redirectToRoute('admin_hotels_list');
    }

    #[Route('/{hotelId<\d+>}', name: 'show', methods: ['GET'])]
    public function show(
        int $hotelId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        // Get all reservations for this hotel's rooms
        $reservations = [];
        foreach ($hotel->getChambres() as $chambre) {
            foreach ($chambre->getReservations() as $reservation) {
                $reservations[] = $reservation;
            }
        }
        
        return $this->render('admin/hotels/show.html.twig', [
            'hotel' => $hotel,
            'reservations' => $reservations,
        ]);
    }

    #[Route('/{hotelId<\d+>}/reservations', name: 'reservations', methods: ['GET'])]
    public function reservations(
        int $hotelId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        // Get all reservations for this hotel's rooms
        $reservations = [];
        foreach ($hotel->getChambres() as $chambre) {
            foreach ($chambre->getReservations() as $reservation) {
                $reservations[] = $reservation;
            }
        }
        
        return $this->render('admin/hotels/reservations.html.twig', [
            'hotel' => $hotel,
            'reservations' => $reservations,
        ]);
    }

    #[Route('/{hotelId<\d+>}/reservations/export/pdf', name: 'reservations_export_pdf', methods: ['GET'])]
    public function exportReservationsPdf(
        int $hotelId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);

        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }

        $reservations = [];
        foreach ($hotel->getChambres() as $chambre) {
            foreach ($chambre->getReservations() as $reservation) {
                $reservations[] = $reservation;
            }
        }

        usort(
            $reservations,
            static fn (ReservationChambre $left, ReservationChambre $right): int => $right->getDateReservation() <=> $left->getDateReservation()
        );

        $html = $this->renderView('admin/hotels/reservations_pdf.html.twig', [
            'hotel' => $hotel,
            'reservations' => $reservations,
            'generatedAt' => new \DateTimeImmutable(),
        ]);

        return $this->renderPdfResponse($html, sprintf('hotel-%d-reservations.pdf', $hotel->getIdHotel()));
    }

    #[Route('/{hotelId<\d+>}/reservations/create', name: 'reservation_create', methods: ['GET', 'POST'])]
    public function createReservation(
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
                $chambreId = $request->request->get('chambre_id');
                $userId = $request->request->get('user_id');
                $dateCheckin = $request->request->get('date_checkin');
                $dateCheckout = $request->request->get('date_checkout');
                $statut = $request->request->get('statut') ?? 'confirmée';
                
                // Check for empty required fields before parsing
                if (empty($chambreId)) {
                    $errors['chambre'] = 'Chambre is required.';
                }
                if (empty($userId)) {
                    $errors['user'] = 'User is required.';
                }
                if (empty($dateCheckin)) {
                    $errors['dateCheckin'] = 'Check-in date is required.';
                }
                if (empty($dateCheckout)) {
                    $errors['dateCheckout'] = 'Check-out date is required.';
                }
                if (empty($statut)) {
                    $errors['statut'] = 'Status is required.';
                }
                
                // If there are any field errors, return early
                if (!empty($errors)) {
                    $chambres = $hotel->getChambres();
                    $users = $em->getRepository(User::class)->findAll();
                    
                    return $this->render('admin/hotels/reservation_create.html.twig', [
                        'hotel' => $hotel,
                        'chambres' => $chambres,
                        'users' => $users,
                        'errors' => $errors,
                    ]);
                }
                
                $chambre = $em->getRepository(HotelChambre::class)->find($chambreId);
                $user = $em->getRepository(User::class)->find($userId);
                
                if (!$chambre || $chambre->getHotel()->getIdHotel() !== $hotelId) {
                    $errors['chambre'] = 'Chambre invalide';
                } elseif (!$user) {
                    $errors['user'] = 'Utilisateur non trouvé';
                } else {
                    $dateCheckinObject = new \DateTime($dateCheckin);
                    $dateCheckoutObject = new \DateTime($dateCheckout);

                    if ($dateCheckinObject >= $dateCheckoutObject) {
                        $errors['dateCheckout'] = 'Check-out date must be after check-in date.';
                    }

                    if (!empty($errors)) {
                        $chambres = $hotel->getChambres();
                        $users = $em->getRepository(User::class)->findAll();
                        
                        return $this->render('admin/hotels/reservation_create.html.twig', [
                            'hotel' => $hotel,
                            'chambres' => $chambres,
                            'users' => $users,
                            'errors' => $errors,
                        ]);
                    }

                    $pricing = $this->calculateReservationPricing(
                        $dateCheckoutObject->diff($dateCheckinObject)->days,
                        (float) $chambre->getPrixChambre()
                    );

                    $reservation = new ReservationChambre();
                    $reservation->setChambre($chambre);
                    $reservation->setUser($user);
                    $reservation->setDateCheckin($dateCheckinObject);
                    $reservation->setDateCheckout($dateCheckoutObject);
                    $reservation->setDiscount(number_format($pricing['discountPercentage'], 2, '.', ''));
                    $reservation->setPrixTotal(number_format($pricing['finalTotal'], 2, '.', ''));
                    $reservation->setStatut($statut);
                    $reservation->setDateReservation(new \DateTime());
                    
                    // Validate
                    $validationErrors = $validator->validate($reservation);
                    if (count($validationErrors) > 0) {
                        foreach ($validationErrors as $error) {
                            $propertyPath = $error->getPropertyPath();
                            // Convert snake_case to camelCase for Twig
                            $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                            $errors[$camelCasePath] = $error->getMessage();
                        }
                        
                        $chambres = $hotel->getChambres();
                        $users = $em->getRepository(User::class)->findAll();
                        
                        return $this->render('admin/hotels/reservation_create.html.twig', [
                            'hotel' => $hotel,
                            'chambres' => $chambres,
                            'users' => $users,
                            'errors' => $errors,
                        ]);
                    }
                    
                    $em->persist($reservation);
                    $em->flush();
                    
                    $this->addFlash('success', 'Réservation créée avec succès!');
                    return $this->redirectToRoute('admin_hotels_reservations', ['hotelId' => $hotelId]);
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur: ' . $e->getMessage());
            }
        }
        
        $chambres = $hotel->getChambres();
        $users = $em->getRepository(User::class)->findAll();
        
        return $this->render('admin/hotels/reservation_create.html.twig', [
            'hotel' => $hotel,
            'chambres' => $chambres,
            'users' => $users,
            'errors' => $errors,
        ]);
    }

    #[Route('/reservation/{reservationId<\d+>}/edit', name: 'reservation_edit', methods: ['GET', 'POST'])]
    public function editReservation(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $reservation = $em->getRepository(ReservationChambre::class)->find($reservationId);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }
        
        $hotel = $reservation->getChambre()->getHotel();
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                $dateCheckin = $request->request->get('date_checkin');
                $dateCheckout = $request->request->get('date_checkout');
                $statut = $request->request->get('statut');
                
                // Check for empty required fields before parsing
                if (empty($dateCheckin)) {
                    $errors['dateCheckin'] = 'Check-in date is required.';
                }
                if (empty($dateCheckout)) {
                    $errors['dateCheckout'] = 'Check-out date is required.';
                }
                if (empty($statut)) {
                    $errors['statut'] = 'Status is required.';
                }
                
                // If there are any field errors, return early
                if (!empty($errors)) {
                    return $this->render('admin/hotels/reservation_edit.html.twig', [
                        'reservation' => $reservation,
                        'hotel' => $hotel,
                        'errors' => $errors,
                    ]);
                }
                
                $dateCheckinObject = new \DateTime($dateCheckin);
                $dateCheckoutObject = new \DateTime($dateCheckout);

                if ($dateCheckinObject >= $dateCheckoutObject) {
                    $errors['dateCheckout'] = 'Check-out date must be after check-in date.';
                }

                if (!empty($errors)) {
                    return $this->render('admin/hotels/reservation_edit.html.twig', [
                        'reservation' => $reservation,
                        'hotel' => $hotel,
                        'errors' => $errors,
                    ]);
                }

                $pricing = $this->calculateReservationPricing(
                    $dateCheckoutObject->diff($dateCheckinObject)->days,
                    (float) $reservation->getChambre()->getPrixChambre()
                );

                $reservation->setDateCheckin($dateCheckinObject);
                $reservation->setDateCheckout($dateCheckoutObject);
                $reservation->setDiscount(number_format($pricing['discountPercentage'], 2, '.', ''));
                $reservation->setPrixTotal(number_format($pricing['finalTotal'], 2, '.', ''));
                $reservation->setStatut($statut);
                
                // Validate
                $validationErrors = $validator->validate($reservation);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $propertyPath = $error->getPropertyPath();
                        // Convert snake_case to camelCase for Twig
                        $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                        $errors[$camelCasePath] = $error->getMessage();
                    }
                    
                    return $this->render('admin/hotels/reservation_edit.html.twig', [
                        'reservation' => $reservation,
                        'hotel' => $hotel,
                        'errors' => $errors,
                    ]);
                }
                
                $em->flush();
                
                $this->addFlash('success', 'Réservation mise à jour avec succès!');
                return $this->redirectToRoute('admin_hotels_reservations', ['hotelId' => $hotel->getIdHotel()]);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur: ' . $e->getMessage());
            }
        }
        
        return $this->render('admin/hotels/reservation_edit.html.twig', [
            'reservation' => $reservation,
            'hotel' => $hotel,
            'errors' => $errors,
        ]);
    }

    #[Route('/reservation/{reservationId<\d+>}/delete', name: 'reservation_delete', methods: ['POST'])]
    public function deleteReservation(
        int $reservationId,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationChambre::class)->find($reservationId);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }
        
        $hotelId = $reservation->getChambre()->getHotel()->getIdHotel();
        
        $em->remove($reservation);
        $em->flush();
        
        $this->addFlash('success', 'Réservation supprimée avec succès!');
        return $this->redirectToRoute('admin_hotels_reservations', ['hotelId' => $hotelId]);
    }

    private function calculateReservationPricing(int $nights, float $pricePerNight): array
    {
        $baseTotal = $nights * $pricePerNight;
        $discountPercentage = $this->resolveDiscountPercentage($nights);
        $discountAmount = $baseTotal * ($discountPercentage / 100);
        $finalTotal = max(0, $baseTotal - $discountAmount);

        return [
            'baseTotal' => $baseTotal,
            'discountPercentage' => $discountPercentage,
            'discountAmount' => $discountAmount,
            'finalTotal' => $finalTotal,
        ];
    }

    private function resolveDiscountPercentage(int $nights): float
    {
        return match (true) {
            $nights >= 15 => 20.0,
            $nights >= 8 => 15.0,
            $nights >= 5 => 10.0,
            $nights >= 3 => 5.0,
            default => 0.0,
        };
    }

    private function renderPdfResponse(string $html, string $filename): Response
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            ]
        );
    }
}
