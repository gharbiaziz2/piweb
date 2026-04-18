<?php

namespace App\Controller;

use App\Entity\ReservationActivite;
use App\Entity\Activite;
use App\Entity\Voyage;
use App\Entity\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/reservation-activites', name: 'admin_reservation_activites_')]
#[IsGranted('ROLE_ADMIN')]
class AdminReservationActiviteController extends AbstractController
{
    #[Route('', name: 'list')]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        $qb = $em->createQueryBuilder()
            ->select('r')
            ->from(ReservationActivite::class, 'r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u');
        
        if ($search) {
            $qb->andWhere('LOWER(u.email) LIKE LOWER(:search) OR LOWER(r.statut) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        if ($sort === 'oldest') {
            $qb->orderBy('r.date_reservation', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('r.date_reservation', 'DESC');
        } else {
            $qb->orderBy('r.id_reservation_activite', 'ASC');
        }
        
        $reservations = $qb->getQuery()->getResult();
        
        return $this->render('admin/reservation_activites/list.html.twig', [
            'reservations' => $reservations,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    #[Route('/export/pdf', name: 'export_pdf', methods: ['GET'])]
    public function exportPdf(Request $request, EntityManagerInterface $em): Response
    {
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');

        $qb = $em->createQueryBuilder()
            ->select('r', 'u', 'a', 'v')
            ->from(ReservationActivite::class, 'r')
            ->leftJoin('r.user', 'u')
            ->leftJoin('r.activite', 'a')
            ->leftJoin('r.voyage', 'v');

        if ($search) {
            $qb->andWhere('LOWER(u.email) LIKE LOWER(:search) OR LOWER(r.statut) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($sort === 'oldest') {
            $qb->orderBy('r.date_reservation', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('r.date_reservation', 'DESC');
        } else {
            $qb->orderBy('r.id_reservation_activite', 'ASC');
        }

        $reservations = $qb->getQuery()->getResult();

        $html = $this->renderView('admin/reservation_activites/pdf.html.twig', [
            'reservations' => $reservations,
            'generatedAt' => new \DateTimeImmutable(),
            'search' => $search,
            'sort' => $sort,
        ]);

        return $this->renderPdfResponse($html, 'activity-reservations.pdf');
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $reservation = new ReservationActivite();
        $errors = [];
        
        if ($request->isMethod('POST')) {
            $userId = (int) $request->request->get('user');
            $user = $em->getRepository(User::class)->find($userId);
            
            if ($user) {
                $reservation->setUser($user);
            }
            
            $voyageId = (int) $request->request->get('voyage');
            $voyage = $em->getRepository(Voyage::class)->find($voyageId);
            
            if ($voyage) {
                $reservation->setVoyage($voyage);
            }
            
            $activiteId = (int) $request->request->get('activite');
            $activite = $em->getRepository(Activite::class)->find($activiteId);
            
            if ($activite) {
                $reservation->setActivite($activite);
            }
            
            $dateStr = $request->request->get('date_reservation');
            if ($dateStr) {
                $date = \DateTime::createFromFormat('Y-m-d', $dateStr);
                if ($date) {
                    $reservation->setDateReservation($date);
                }
            }
            
            $montantTotal = $request->request->get('montant_total', '0');
            $reservation->setMontantTotal($montantTotal);
            
            $statut = $request->request->get('statut', 'EN_ATTENTE');
            $reservation->setStatut($statut);
            
            $phoneNumber = $request->request->get('phone_number');
            if ($phoneNumber) {
                $reservation->setPhoneNumber($phoneNumber);
            }
            
            $violations = $validator->validate($reservation);
            
            if (count($violations) > 0) {
                foreach ($violations as $violation) {
                    $propertyPath = $violation->getPropertyPath();
                    if (!isset($errors[$propertyPath])) {
                        $errors[$propertyPath] = [];
                    }
                    $errors[$propertyPath][] = $violation->getMessage();
                }
            } else {
                $em->persist($reservation);
                $em->flush();
                
                $this->addFlash('success', 'Activity reservation created successfully');
                return $this->redirectToRoute('admin_reservation_activites_show', ['id' => $reservation->getIdReservationActivite()]);
            }
        }
        
        $users = $em->getRepository(User::class)->findAll();
        $voyages = $em->getRepository(Voyage::class)->findAll();
        $activites = $em->getRepository(Activite::class)->findAll();
        
        return $this->render('admin/reservation_activites/form.html.twig', [
            'reservation' => $reservation,
            'users' => $users,
            'voyages' => $voyages,
            'activites' => $activites,
            'errors' => $errors,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show')]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $reservation = $em->getRepository(ReservationActivite::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        
        return $this->render('admin/reservation_activites/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $reservation = $em->getRepository(ReservationActivite::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            $userId = (int) $request->request->get('user');
            $user = $em->getRepository(User::class)->find($userId);
            
            if ($user) {
                $reservation->setUser($user);
            }
            
            $voyageId = (int) $request->request->get('voyage');
            $voyage = $em->getRepository(Voyage::class)->find($voyageId);
            
            if ($voyage) {
                $reservation->setVoyage($voyage);
            }
            
            $activiteId = (int) $request->request->get('activite');
            $activite = $em->getRepository(Activite::class)->find($activiteId);
            
            if ($activite) {
                $reservation->setActivite($activite);
            }
            
            $dateStr = $request->request->get('date_reservation');
            if ($dateStr) {
                $date = \DateTime::createFromFormat('Y-m-d', $dateStr);
                if ($date) {
                    $reservation->setDateReservation($date);
                }
            }
            
            $montantTotal = $request->request->get('montant_total', '0');
            $reservation->setMontantTotal($montantTotal);
            
            $statut = $request->request->get('statut', 'EN_ATTENTE');
            $reservation->setStatut($statut);
            
            $phoneNumber = $request->request->get('phone_number');
            $reservation->setPhoneNumber($phoneNumber);
            
            $violations = $validator->validate($reservation);
            
            if (count($violations) > 0) {
                foreach ($violations as $violation) {
                    $propertyPath = $violation->getPropertyPath();
                    if (!isset($errors[$propertyPath])) {
                        $errors[$propertyPath] = [];
                    }
                    $errors[$propertyPath][] = $violation->getMessage();
                }
            } else {
                $em->flush();
                
                $this->addFlash('success', 'Activity reservation updated successfully');
                return $this->redirectToRoute('admin_reservation_activites_show', ['id' => $reservation->getIdReservationActivite()]);
            }
        }
        
        $users = $em->getRepository(User::class)->findAll();
        $voyages = $em->getRepository(Voyage::class)->findAll();
        $activites = $em->getRepository(Activite::class)->findAll();
        
        return $this->render('admin/reservation_activites/form.html.twig', [
            'reservation' => $reservation,
            'users' => $users,
            'voyages' => $voyages,
            'activites' => $activites,
            'errors' => $errors,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $reservation = $em->getRepository(ReservationActivite::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        
        if ($this->isCsrfTokenValid('delete_' . $id, $request->request->get('_token'))) {
            $em->remove($reservation);
            $em->flush();
            
            $this->addFlash('success', 'Activity reservation deleted successfully');
        }
        
        return $this->redirectToRoute('admin_reservation_activites_list');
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
