<?php

namespace App\Controller;

use App\Entity\Voyage;
use App\Entity\Destination;
use App\Entity\User;
use App\Entity\ReservationVoyage;
use App\Entity\ProgrammeVoyage;
use App\Service\ReservationVoyageMailer;
use App\Service\VoyageDiscountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/voyages')]
#[IsGranted('ROLE_ADMIN')]
class AdminVoyageController extends AbstractController
{
    /**
     * List all voyages with filters
     */
    #[Route('', name: 'admin_voyages_list', methods: ['GET'])]
    public function list(Request $request, EntityManagerInterface $em, VoyageDiscountService $voyageDiscountService): Response
    {
        $voyageDiscountService->ensureAdminNotifications($em);

        // Get filter parameters
        $search = $request->query->get('search', '');
        $statut = $request->query->get('statut', '');
        $sort = $request->query->get('sort', 'newest');
        
        // Build query dynamically
        $qb = $em->getRepository(Voyage::class)->createQueryBuilder('v');
        
        // Filter by search term (type_voyage only)
        if (!empty($search)) {
            $qb->andWhere('v.type_voyage LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        // Filter by statut
        if (!empty($statut)) {
            $qb->andWhere('v.statut = :statut')
               ->setParameter('statut', $statut);
        }
        
        // Sort
        if ($sort === 'oldest') {
            $qb->orderBy('v.date_depart', 'ASC');
        } else {
            // Default to newest
            $qb->orderBy('v.date_depart', 'DESC');
        }
        
        $voyages = $qb->getQuery()->getResult();
        
        // Get unique statuts for filter dropdown
        $allVoyages = $em->getRepository(Voyage::class)->findAll();
        $statuts = array_unique(array_map(fn($v) => $v->getStatut(), $allVoyages));
        $voyagePricing = [];
        foreach ($voyages as $voyage) {
            $voyagePricing[$voyage->getIdVoyage()] = $voyageDiscountService->getPricingDetails($voyage);
        }

        return $this->render('admin/voyages/list.html.twig', [
            'voyages' => $voyages,
            'voyagePricing' => $voyagePricing,
            'route' => 'admin_voyages_list',
            'search' => $search,
            'statut' => $statut,
            'sort' => $sort,
            'statuts' => $statuts,
        ]);
    }

    /**
     * List all reservations
     */
    #[Route('/reservations', name: 'admin_reservations_all', methods: ['GET'])]
    public function allReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationVoyage::class)->findBy(
            [],
            ['date_reservation' => 'DESC']
        );

        return $this->render('admin/reservations/all.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    /**
     * Create a new voyage
     */
    #[Route('/create', name: 'admin_voyages_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $voyage = new Voyage();
        $user = $this->getUser();
        
        // Set the guide to the current user
        if ($user instanceof User) {
            $voyage->setGuide($user);
        }
        $errors = [];
        $destinations = $em->getRepository(Destination::class)->findAll();

        if ($request->isMethod('POST')) {
            try {
                // Get form values
                $typeVoyage = $request->request->get('type_voyage') ?? '';
                $dateDepart = $request->request->get('dateDepart');
                $dateRetour = $request->request->get('dateRetour');
                $prix = $request->request->get('prix');
                $placesDisponibles = $request->request->get('placesDisponibles');
                $statut = $request->request->get('statut') ?? 'visible';
                
                // Check for empty required fields before parsing
                if (empty($typeVoyage)) {
                    $errors['typeVoyage'] = 'Voyage type is required.';
                } else {
                    // Validate typeVoyage contains only characters (letters, spaces, hyphens, apostrophes)
                    if (!preg_match('/^[a-zA-ZÀ-ÿ\s\-\']+$/', $typeVoyage)) {
                        $errors['typeVoyage'] = 'Voyage type must contain only letters, spaces, hyphens, and apostrophes (no numbers).';
                    } elseif (strlen($typeVoyage) < 3) {
                        $errors['typeVoyage'] = 'Voyage type must be at least 3 characters long.';
                    } elseif (strlen($typeVoyage) > 80) {
                        $errors['typeVoyage'] = 'Voyage type cannot exceed 80 characters.';
                    }
                }
                if (empty($dateDepart)) {
                    $errors['dateDepart'] = 'Departure date is required.';
                } else {
                    // Validate departure date format and value
                    $departDateTime = $this->validateAndParseDate($dateDepart);
                    if ($departDateTime === null) {
                        $errors['dateDepart'] = 'Invalid departure date format. Use YYYY-MM-DD.';
                    } elseif ($departDateTime < new \DateTime('today')) {
                        $errors['dateDepart'] = 'Departure date cannot be in the past.';
                    }
                }
                
                if (empty($dateRetour)) {
                    $errors['dateRetour'] = 'Return date is required.';
                } else {
                    // Validate return date format and value
                    $returnDateTime = $this->validateAndParseDate($dateRetour);
                    if ($returnDateTime === null) {
                        $errors['dateRetour'] = 'Invalid return date format. Use YYYY-MM-DD.';
                    } elseif ($returnDateTime < new \DateTime('today')) {
                        $errors['dateRetour'] = 'Return date cannot be in the past.';
                    }
                }
                
                // Validate date relationship: departure must be before return
                if (!empty($dateDepart) && !empty($dateRetour) && !isset($errors['dateDepart']) && !isset($errors['dateRetour'])) {
                    $departDateTime = new \DateTime($dateDepart);
                    $returnDateTime = new \DateTime($dateRetour);
                    if ($departDateTime >= $returnDateTime) {
                        $errors['dateRetour'] = 'Return date must be after departure date.';
                    }
                }
                
                // Validate Prix field
                if (empty($prix)) {
                    $errors['prix'] = 'Price is required.';
                } else {
                    // Check if it's a valid number
                    if (!is_numeric($prix)) {
                        $errors['prix'] = 'Price must be a valid number.';
                    } elseif ((float)$prix <= 0) {
                        $errors['prix'] = 'Price must be greater than 0.';
                    } elseif ((float)$prix > 999999.99) {
                        $errors['prix'] = 'Price cannot exceed 999999.99 TND.';
                    }
                }
                
                // Validate Places Disponibles field
                if (empty($placesDisponibles) && $placesDisponibles !== '0') {
                    $errors['placesDisponibles'] = 'Available places is required.';
                } else {
                    // Check if it's a valid integer
                    if (!is_numeric($placesDisponibles) || strpos($placesDisponibles, '.') !== false) {
                        $errors['placesDisponibles'] = 'Available places must be a whole number.';
                    } else {
                        $placesInt = (int)$placesDisponibles;
                        if ($placesInt < 0) {
                            $errors['placesDisponibles'] = 'Available places cannot be negative.';
                        } elseif ($placesInt > 10000) {
                            $errors['placesDisponibles'] = 'Available places cannot exceed 10000.';
                        }
                    }
                }
                
                // Validate Destinations (optional but if provided should be valid)
                $destinationIds = $request->request->all('destinations');
                if (!empty($destinationIds)) {
                    foreach ($destinationIds as $destId) {
                        if (!is_numeric($destId)) {
                            $errors['destinations'] = 'Invalid destination selected.';
                            break;
                        }
                        $destination = $em->getRepository(Destination::class)->find($destId);
                        if (!$destination) {
                            $errors['destinations'] = 'One or more selected destinations do not exist.';
                            break;
                        }
                    }
                }
                
                if (empty($statut)) {
                    $errors['statut'] = 'Status is required.';
                }
                
                // If there are any field errors, return early
                if (!empty($errors)) {
                    return $this->render('admin/voyages/create.html.twig', [
                        'voyage' => $voyage,
                        'errors' => $errors,
                        'destinations' => $destinations,
                        'route' => 'admin_voyages_list',
                    ]);
                }
                
                // Bind form data to entity using setters
                $voyage->setTypeVoyage($typeVoyage);
                $voyage->setDateDepart(new \DateTime($dateDepart));
                $voyage->setDateRetour(new \DateTime($dateRetour));
                $voyage->setPrix((float)$prix);
                $voyage->setPlacesDisponibles((int)$placesDisponibles);
                $voyage->setStatut($statut);
                
                // Handle image file upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/voyages';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $filename = uniqid('voyage_') . '.' . $imageFile->getClientOriginalExtension();
                    
                    // Move the file
                    $imageFile->move($uploadsDir, $filename);
                    
                    // Store the relative path
                    $voyage->setImage('/uploads/voyages/' . $filename);
                }
                
                // Handle destinations selection
                $destinationIds = $request->request->all('destinations');
                if (!empty($destinationIds)) {
                    foreach ($destinationIds as $destId) {
                        $destination = $em->getRepository(Destination::class)->find($destId);
                        if ($destination) {
                            $voyage->addDestination($destination);
                        }
                    }
                }

                // Validate the voyage entity
                $validationErrors = $validator->validate($voyage);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $propertyPath = $error->getPropertyPath();
                        // Convert snake_case to camelCase for Twig
                        $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                        $errors[$camelCasePath] = $error->getMessage();
                    }

                    return $this->render('admin/voyages/create.html.twig', [
                        'voyage' => $voyage,
                        'errors' => $errors,
                        'destinations' => $destinations,
                        'route' => 'admin_voyages_list',
                    ]);
                }

                // Save the voyage
                $em->persist($voyage);
                $em->flush();

                $this->addFlash('success', 'Voyage créé avec succès!');
                return $this->redirectToRoute('admin_voyages_list');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la création: ' . $e->getMessage());
                
                return $this->render('admin/voyages/create.html.twig', [
                    'voyage' => $voyage,
                    'errors' => $errors,
                    'destinations' => $destinations,
                    'route' => 'admin_voyages_list',
                ]);
            }
        }

        return $this->render('admin/voyages/create.html.twig', [
            'voyage' => $voyage,
            'errors' => [],
            'destinations' => $destinations,
            'route' => 'admin_voyages_list',
        ]);
    }

    /**
     * Edit a voyage
     */
    #[Route('/{voyageId<\d+>}/edit', name: 'admin_voyages_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $errors = [];
        $destinations = $em->getRepository(Destination::class)->findAll();

        if ($request->isMethod('POST')) {
            try {
                // Get form values
                $typeVoyage = $request->request->get('type_voyage') ?? $voyage->getTypeVoyage();
                $dateDepart = $request->request->get('dateDepart');
                $dateRetour = $request->request->get('dateRetour');
                $prix = $request->request->get('prix');
                $placesDisponibles = $request->request->get('placesDisponibles');
                $statut = $request->request->get('statut') ?? 'visible';
                
                // Check for empty required fields before parsing
                if (empty($typeVoyage)) {
                    $errors['typeVoyage'] = 'Voyage type is required.';
                } else {
                    // Validate typeVoyage contains only characters (letters, spaces, hyphens, apostrophes)
                    if (!preg_match('/^[a-zA-ZÀ-ÿ\s\-\']+$/', $typeVoyage)) {
                        $errors['typeVoyage'] = 'Voyage type must contain only letters, spaces, hyphens, and apostrophes (no numbers).';
                    } elseif (strlen($typeVoyage) < 3) {
                        $errors['typeVoyage'] = 'Voyage type must be at least 3 characters long.';
                    } elseif (strlen($typeVoyage) > 80) {
                        $errors['typeVoyage'] = 'Voyage type cannot exceed 80 characters.';
                    }
                }
                if (empty($dateDepart)) {
                    $errors['dateDepart'] = 'Departure date is required.';
                } else {
                    // Validate departure date format and value
                    $departDateTime = $this->validateAndParseDate($dateDepart);
                    if ($departDateTime === null) {
                        $errors['dateDepart'] = 'Invalid departure date format. Use YYYY-MM-DD.';
                    } elseif ($departDateTime < new \DateTime('today')) {
                        $errors['dateDepart'] = 'Departure date cannot be in the past.';
                    }
                }
                
                if (empty($dateRetour)) {
                    $errors['dateRetour'] = 'Return date is required.';
                } else {
                    // Validate return date format and value
                    $returnDateTime = $this->validateAndParseDate($dateRetour);
                    if ($returnDateTime === null) {
                        $errors['dateRetour'] = 'Invalid return date format. Use YYYY-MM-DD.';
                    } elseif ($returnDateTime < new \DateTime('today')) {
                        $errors['dateRetour'] = 'Return date cannot be in the past.';
                    }
                }
                
                // Validate date relationship: departure must be before return
                if (!empty($dateDepart) && !empty($dateRetour) && !isset($errors['dateDepart']) && !isset($errors['dateRetour'])) {
                    $departDateTime = new \DateTime($dateDepart);
                    $returnDateTime = new \DateTime($dateRetour);
                    if ($departDateTime >= $returnDateTime) {
                        $errors['dateRetour'] = 'Return date must be after departure date.';
                    }
                }
                
                // Validate Prix field
                if (empty($prix)) {
                    $errors['prix'] = 'Price is required.';
                } else {
                    // Check if it's a valid number
                    if (!is_numeric($prix)) {
                        $errors['prix'] = 'Price must be a valid number.';
                    } elseif ((float)$prix <= 0) {
                        $errors['prix'] = 'Price must be greater than 0.';
                    } elseif ((float)$prix > 999999.99) {
                        $errors['prix'] = 'Price cannot exceed 999999.99 TND.';
                    }
                }
                
                // Validate Places Disponibles field
                if (empty($placesDisponibles) && $placesDisponibles !== '0') {
                    $errors['placesDisponibles'] = 'Available places is required.';
                } else {
                    // Check if it's a valid integer
                    if (!is_numeric($placesDisponibles) || strpos($placesDisponibles, '.') !== false) {
                        $errors['placesDisponibles'] = 'Available places must be a whole number.';
                    } else {
                        $placesInt = (int)$placesDisponibles;
                        if ($placesInt < 0) {
                            $errors['placesDisponibles'] = 'Available places cannot be negative.';
                        } elseif ($placesInt > 10000) {
                            $errors['placesDisponibles'] = 'Available places cannot exceed 10000.';
                        }
                    }
                }
                
                // Validate Destinations (optional but if provided should be valid)
                $destinationIds = $request->request->all('destinations');
                if (!empty($destinationIds)) {
                    foreach ($destinationIds as $destId) {
                        if (!is_numeric($destId)) {
                            $errors['destinations'] = 'Invalid destination selected.';
                            break;
                        }
                        $destination = $em->getRepository(Destination::class)->find($destId);
                        if (!$destination) {
                            $errors['destinations'] = 'One or more selected destinations do not exist.';
                            break;
                        }
                    }
                }
                
                if (empty($statut)) {
                    $errors['statut'] = 'Status is required.';
                }
                
                // If there are any field errors, return early
                if (!empty($errors)) {
                    return $this->render('admin/voyages/edit.html.twig', [
                        'voyage' => $voyage,
                        'errors' => $errors,
                        'destinations' => $destinations,
                        'route' => 'admin_voyages_list',
                    ]);
                }
                
                // Update voyage data using setters
                $voyage->setTypeVoyage($typeVoyage);
                $voyage->setDateDepart(new \DateTime($dateDepart));
                $voyage->setDateRetour(new \DateTime($dateRetour));
                $voyage->setPrix((float)$prix);
                $voyage->setPlacesDisponibles((int)$placesDisponibles);
                $voyage->setStatut($statut);
                
                // Handle image file upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/voyages';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Delete old image if it exists
                    if ($voyage->getImage()) {
                        $oldImagePath = $this->getParameter('kernel.project_dir') . '/public' . $voyage->getImage();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                    
                    // Generate unique filename
                    $filename = uniqid('voyage_') . '.' . $imageFile->getClientOriginalExtension();
                    
                    // Move the file
                    $imageFile->move($uploadsDir, $filename);
                    
                    // Store the relative path
                    $voyage->setImage('/uploads/voyages/' . $filename);
                }
                
                // Handle destinations selection - clear and re-add
                $voyage->getDestinations()->clear();
                $destinationIds = $request->request->all('destinations');
                if (!empty($destinationIds)) {
                    foreach ($destinationIds as $destId) {
                        $destination = $em->getRepository(Destination::class)->find($destId);
                        if ($destination) {
                            $voyage->addDestination($destination);
                        }
                    }
                }

                // Validate the voyage entity
                $validationErrors = $validator->validate($voyage);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $propertyPath = $error->getPropertyPath();
                        // Convert snake_case to camelCase for Twig
                        $camelCasePath = lcfirst(str_replace('_', '', ucwords($propertyPath, '_')));
                        $errors[$camelCasePath] = $error->getMessage();
                    }

                    return $this->render('admin/voyages/edit.html.twig', [
                        'voyage' => $voyage,
                        'errors' => $errors,
                        'destinations' => $destinations,
                        'route' => 'admin_voyages_list',
                    ]);
                }

                // Save the voyage
                $em->persist($voyage);
                $em->flush();

                $this->addFlash('success', 'Voyage mis à jour avec succès!');
                return $this->redirectToRoute('admin_voyages_list');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
                
                return $this->render('admin/voyages/edit.html.twig', [
                    'voyage' => $voyage,
                    'errors' => $errors,
                    'destinations' => $destinations,
                    'route' => 'admin_voyages_list',
                ]);
            }
        }

        // Ensure all properties are initialized
        if ($voyage->getTypeVoyage() === null) {
            $voyage->setTypeVoyage('');
        }
        if ($voyage->getStatut() === null) {
            $voyage->setStatut('visible');
        }

        return $this->render('admin/voyages/edit.html.twig', [
            'voyage' => $voyage,
            'errors' => [],
            'destinations' => $destinations,
            'route' => 'admin_voyages_list',
        ]);
    }

    /**
     * View voyage details
     */
    #[Route('/{voyageId<\d+>}', name: 'admin_voyages_show', methods: ['GET'])]
    public function show(int $voyageId, EntityManagerInterface $em): Response
    {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        return $this->render('admin/voyages/show.html.twig', [
            'voyage' => $voyage,
            'route' => 'admin_voyages_list',
        ]);
    }

    /**
     * Delete a voyage
     */
    #[Route('/{voyageId<\d+>}/delete', name: 'admin_voyages_delete', methods: ['POST'])]
    public function delete(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('delete' . $voyageId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        $em->remove($voyage);
        $em->flush();

        $this->addFlash('success', 'Voyage supprimé avec succès!');
        return $this->redirectToRoute('admin_voyages_list');
    }

    /**
     * Manage reservations for a voyage
     */
    #[Route('/{voyageId<\d+>}/reservations', name: 'admin_voyage_reservations', methods: ['GET'])]
    public function manageReservations(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        // Get filter parameters
        $search = $request->query->get('search', '');
        $statut = $request->query->get('statut', '');
        $sort = $request->query->get('sort', '');

        // Build QueryBuilder with filters
        $qb = $em->createQueryBuilder()
            ->select('r')
            ->from(ReservationVoyage::class, 'r')
            ->where('r.voyage = :voyage')
            ->setParameter('voyage', $voyage);
        
        if ($search) {
            $qb->andWhere('LOWER(r.user.email) LIKE LOWER(:search) OR LOWER(r.numero_client) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        if ($statut) {
            $qb->andWhere('r.statut = :statut')
                ->setParameter('statut', $statut);
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('r.date_reservation', 'ASC');
        } else {
            $qb->orderBy('r.date_reservation', 'DESC');
        }
        
        $reservations = $qb->getQuery()->getResult();
        
        // Get unique statuts for filter dropdown
        $allReservations = $em->getRepository(ReservationVoyage::class)->findBy(['voyage' => $voyage]);
        $statuts = array_unique(array_map(fn($r) => $r->getStatut(), $allReservations));

        return $this->render('admin/voyages/reservations.html.twig', [
            'voyage' => $voyage,
            'reservations' => $reservations,
            'search' => $search,
            'statut' => $statut,
            'sort' => $sort,
            'statuts' => $statuts,
        ]);
    }

    /**
     * Confirm a reservation
     */
    #[Route('/reservation/{reservationId<\d+>}/confirm', name: 'admin_voyage_reservation_confirm', methods: ['POST'])]
    public function confirmReservation(
        int $reservationId,
        EntityManagerInterface $em,
        ReservationVoyageMailer $reservationVoyageMailer
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        if ($reservation->getStatut() === 'EN_ATTENTE') {
            $em->persist($reservation);
            $em->flush();

            try {
                $reservationVoyageMailer->sendConfirmationEmail($reservation);
            } catch (\Throwable $e) {
                $this->addFlash('warning', 'La demande de confirmation a ete enregistree, mais l email de confirmation n a pas pu etre envoye.');
            }
            
            $this->addFlash('success', 'Réservation confirmée avec succès!');
        }

        $voyageId = $reservation->getVoyage()->getIdVoyage();
        return $this->redirectToRoute('admin_voyage_reservations', ['voyageId' => $voyageId]);
    }

    /**
     * Cancel a reservation
     */
    #[Route('/reservation/{reservationId<\d+>}/cancel', name: 'admin_voyage_reservation_cancel', methods: ['POST'])]
    public function cancelReservation(
        int $reservationId,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        if ($reservation->getStatut() !== 'ANNULEE') {
            $reservation->setStatut('ANNULEE');
            $em->persist($reservation);
            $em->flush();
            
            $this->addFlash('success', 'Réservation annulée avec succès!');
        }

        $voyageId = $reservation->getVoyage()->getIdVoyage();
        return $this->redirectToRoute('admin_voyage_reservations', ['voyageId' => $voyageId]);
    }

    /**
     * Create a new reservation for a voyage
     */
    #[Route('/{voyageId<\d+>}/reservations/create', name: 'admin_voyage_reservation_create', methods: ['GET', 'POST'])]
    public function createReservation(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $errors = [];

        if ($request->isMethod('POST')) {
            try {
                $userId = $request->request->get('userId');
                $montantTotal = $request->request->get('montantTotal');
                $statut = $request->request->get('statut');

                // Validate Client (userId) field
                if (empty($userId)) {
                    $errors['user'] = 'Client is required.';
                } else {
                    $user = $em->getRepository(User::class)->find($userId);
                    if (!$user) {
                        $errors['user'] = 'Selected client does not exist.';
                    }
                }

                // Validate Montant Total field
                if (empty($montantTotal)) {
                    $errors['montant_total'] = 'Total amount is required.';
                } else {
                    if (!is_numeric($montantTotal)) {
                        $errors['montant_total'] = 'Total amount must be a valid number.';
                    } elseif ((float)$montantTotal <= 0) {
                        $errors['montant_total'] = 'Total amount must be greater than 0.';
                    } elseif ((float)$montantTotal > 999999.99) {
                        $errors['montant_total'] = 'Total amount cannot exceed 999999.99 TND.';
                    }
                }

                // Validate Statut field
                if (empty($statut)) {
                    $errors['statut'] = 'Status is required.';
                } else {
                    $validStatuts = ['EN_ATTENTE', 'CONFIRMEE', 'ANNULEE'];
                    if (!in_array($statut, $validStatuts)) {
                        $errors['statut'] = 'Invalid status selected.';
                    }
                }

                // If there are validation errors, return early
                if (!empty($errors)) {
                    $users = $em->getRepository(User::class)->findAll();
                    return $this->render('admin/voyages/reservation_create.html.twig', [
                        'voyage' => $voyage,
                        'users' => $users,
                        'errors' => $errors,
                    ]);
                }

                $user = $em->getRepository(User::class)->find($userId);
                if ($user) {
                    $reservation = new ReservationVoyage();
                    $reservation->setVoyage($voyage);
                    $reservation->setUser($user);
                    $reservation->setMontantTotal((float)$montantTotal);
                    $reservation->setStatut($statut);
                    $reservation->setDateReservation(new \DateTime());

                    // Validate the entity
                    $validationErrors = $validator->validate($reservation);
                    if (count($validationErrors) > 0) {
                        foreach ($validationErrors as $error) {
                            $errors[$error->getPropertyPath()] = $error->getMessage();
                        }
                        
                        $users = $em->getRepository(User::class)->findAll();
                        return $this->render('admin/voyages/reservation_create.html.twig', [
                            'voyage' => $voyage,
                            'users' => $users,
                            'errors' => $errors,
                        ]);
                    }

                    $em->persist($reservation);
                    $em->flush();

                    $this->addFlash('success', 'Réservation créée avec succès!');
                    return $this->redirectToRoute('admin_voyage_reservations', ['voyageId' => $voyageId]);
                }
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la création: ' . $e->getMessage();
            }
        }

        $users = $em->getRepository(User::class)->findAll();

        return $this->render('admin/voyages/reservation_create.html.twig', [
            'voyage' => $voyage,
            'users' => $users,
            'errors' => $errors,
        ]);
    }

    /**
     * Edit a reservation
     */
    #[Route('/reservation/{reservationId<\d+>}/edit', name: 'admin_voyage_reservation_edit', methods: ['GET', 'POST'])]
    public function editReservation(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        $errors = [];

        if ($request->isMethod('POST')) {
            try {
                $montantTotal = $request->request->get('montantTotal');
                $statut = $request->request->get('statut');

                $reservation->setMontantTotal((float)$montantTotal);
                $reservation->setStatut($statut);

                // Validate the entity
                $validationErrors = $validator->validate($reservation);
                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }
                    
                    return $this->render('admin/voyages/reservation_edit.html.twig', [
                        'reservation' => $reservation,
                        'errors' => $errors,
                    ]);
                }

                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Réservation mise à jour avec succès!');
                return $this->redirectToRoute('admin_voyage_reservations', ['voyageId' => $reservation->getVoyage()->getIdVoyage()]);
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la mise à jour: ' . $e->getMessage();
            }
        }

        return $this->render('admin/voyages/reservation_edit.html.twig', [
            'reservation' => $reservation,
            'errors' => $errors,
        ]);
    }

    /**
     * Delete a reservation
     */
    #[Route('/reservation/{reservationId<\d+>}/delete', name: 'admin_voyage_reservation_delete', methods: ['POST'])]
    public function deleteReservation(
        int $reservationId,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        $voyageId = $reservation->getVoyage()->getIdVoyage();
        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation supprimée avec succès!');
        return $this->redirectToRoute('admin_voyage_reservations', ['voyageId' => $voyageId]);
    }

    /**
     * Show a reservation
     */
    #[Route('/reservation/{reservationId<\d+>}/show', name: 'admin_voyage_reservation_show', methods: ['GET'])]
    public function showReservation(
        int $reservationId,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        return $this->render('admin/voyages/reservation_show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    /**
     * List all programmes for a voyage
     */
    #[Route('/{voyageId<\d+>}/programmes', name: 'admin_voyage_programmes', methods: ['GET'])]
    public function listProgrammes(
        int $voyageId,
        EntityManagerInterface $em
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $programmes = $em->getRepository(ProgrammeVoyage::class)->findBy(
            ['voyage' => $voyage],
            ['jour' => 'ASC']
        );

        return $this->render('admin/voyages/programmes.html.twig', [
            'voyage' => $voyage,
            'programmes' => $programmes,
        ]);
    }

    /**
     * Create a new programme for a voyage
     */
    #[Route('/{voyageId<\d+>}/programmes/create', name: 'admin_voyage_programme_create', methods: ['GET', 'POST'])]
    public function createProgramme(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $programme = new ProgrammeVoyage();
        $errors = [];

        // Calculate available days based on voyage dates
        $dateDepart = $voyage->getDateDepart();
        $dateRetour = $voyage->getDateRetour();
        $numDays = $dateRetour->diff($dateDepart)->days + 1;
        $availableDays = range(1, $numDays);

        if ($request->isMethod('POST')) {
            try {
                $programme->setVoyage($voyage);
                $programme->setJour((int)$request->request->get('jour'));
                $programme->setTitre($request->request->get('titre') ?? '');
                $programme->setDescription($request->request->get('description') ?? '');
                $programme->setLieu($request->request->get('lieu') ?? '');
                $programme->setHeureDebut(new \DateTime($request->request->get('heure_debut')));
                $programme->setHeureFin(new \DateTime($request->request->get('heure_fin')));
                
                // Handle image file upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/programmes';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $filename = uniqid('programme_') . '.' . $imageFile->getClientOriginalExtension();
                    
                    // Move the file
                    $imageFile->move($uploadsDir, $filename);
                    
                    // Store the relative path
                    $programme->setImage('/uploads/programmes/' . $filename);
                }

                // Validate the programme entity
                $validationErrors = $validator->validate($programme);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }

                    return $this->render('admin/voyages/programme_create.html.twig', [
                        'voyage' => $voyage,
                        'programme' => $programme,
                        'errors' => $errors,
                        'availableDays' => $availableDays,
                    ]);
                }

                // Save the programme
                $em->persist($programme);
                $em->flush();

                $this->addFlash('success', 'Programme créé avec succès!');
                return $this->redirectToRoute('admin_voyage_programmes', ['voyageId' => $voyageId]);
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la création: ' . $e->getMessage();

                return $this->render('admin/voyages/programme_create.html.twig', [
                    'voyage' => $voyage,
                    'programme' => $programme,
                    'errors' => $errors,
                    'availableDays' => $availableDays,
                ]);
            }
        }

        return $this->render('admin/voyages/programme_create.html.twig', [
            'voyage' => $voyage,
            'programme' => $programme,
            'errors' => [],
            'availableDays' => $availableDays,
        ]);
    }

    /**
     * Edit a programme
     */
    #[Route('/programmes/{programmeId<\d+>}/edit', name: 'admin_voyage_programme_edit', methods: ['GET', 'POST'])]
    public function editProgramme(
        int $programmeId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $programme = $em->getRepository(ProgrammeVoyage::class)->find($programmeId);

        if (!$programme) {
            throw $this->createNotFoundException('Programme not found');
        }

        $voyage = $programme->getVoyage();
        $voyageId = $voyage->getIdVoyage();
        $errors = [];

        // Calculate available days based on voyage dates
        $dateDepart = $voyage->getDateDepart();
        $dateRetour = $voyage->getDateRetour();
        $numDays = $dateRetour->diff($dateDepart)->days + 1;
        $availableDays = range(1, $numDays);

        if ($request->isMethod('POST')) {
            try {
                $programme->setJour((int)$request->request->get('jour'));
                $programme->setTitre($request->request->get('titre') ?? '');
                $programme->setDescription($request->request->get('description') ?? '');
                $programme->setLieu($request->request->get('lieu') ?? '');
                $programme->setHeureDebut(new \DateTime($request->request->get('heure_debut')));
                $programme->setHeureFin(new \DateTime($request->request->get('heure_fin')));
                
                // Handle image file upload
                $imageFile = $request->files->get('image');
                if ($imageFile) {
                    // Delete old image if exists
                    if ($programme->getImage()) {
                        $oldImagePath = $this->getParameter('kernel.project_dir') . '/public' . $programme->getImage();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                    
                    $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/programmes';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $filename = uniqid('programme_') . '.' . $imageFile->getClientOriginalExtension();
                    
                    // Move the file
                    $imageFile->move($uploadsDir, $filename);
                    
                    // Store the relative path
                    $programme->setImage('/uploads/programmes/' . $filename);
                }


                // Validate the programme entity
                $validationErrors = $validator->validate($programme);

                if (count($validationErrors) > 0) {
                    foreach ($validationErrors as $error) {
                        $errors[$error->getPropertyPath()] = $error->getMessage();
                    }

                    return $this->render('admin/voyages/programme_edit.html.twig', [
                        'voyage' => $voyage,
                        'programme' => $programme,
                        'errors' => $errors,
                        'availableDays' => $availableDays,
                    ]);
                }

                // Save the programme
                $em->persist($programme);
                $em->flush();

                $this->addFlash('success', 'Programme mis à jour avec succès!');
                return $this->redirectToRoute('admin_voyage_programmes', ['voyageId' => $voyageId]);
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la mise à jour: ' . $e->getMessage();

                return $this->render('admin/voyages/programme_edit.html.twig', [
                    'voyage' => $voyage,
                    'programme' => $programme,
                    'errors' => $errors,
                    'availableDays' => $availableDays,
                ]);
            }
        }

        return $this->render('admin/voyages/programme_edit.html.twig', [
            'voyage' => $voyage,
            'programme' => $programme,
            'errors' => [],
            'availableDays' => $availableDays,
        ]);
    }

    /**
     * Delete a programme
     */
    #[Route('/programmes/{programmeId<\d+>}/delete', name: 'admin_voyage_programme_delete', methods: ['POST'])]
    public function deleteProgramme(
        int $programmeId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $programme = $em->getRepository(ProgrammeVoyage::class)->find($programmeId);

        if (!$programme) {
            throw $this->createNotFoundException('Programme not found');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('delete' . $programmeId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        $voyageId = $programme->getVoyage()->getIdVoyage();
        $em->remove($programme);
        $em->flush();

        $this->addFlash('success', 'Programme supprimé avec succès!');
        return $this->redirectToRoute('admin_voyage_programmes', ['voyageId' => $voyageId]);
    }

    /**
     * Validate and parse a date string in YYYY-MM-DD format
     * 
     * @param string $dateString The date string to parse
     * @return \DateTime|null The parsed DateTime object or null if invalid
     */
    private function validateAndParseDate(string $dateString): ?\DateTime
    {
        try {
            // Try to parse the date
            $dateTime = \DateTime::createFromFormat('Y-m-d', $dateString);
            
            // Check if the date is valid (DateTime will return false for invalid dates like 2024-02-30)
            if ($dateTime === false) {
                return null;
            }
            
            return $dateTime;
        } catch (\Exception $e) {
            return null;
        }
    }
}
