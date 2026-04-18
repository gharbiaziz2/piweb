<?php

namespace App\Controller;

use App\Entity\ReservationTransport;
use App\Entity\User;
use App\Entity\TransportLocal;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/reservation-transports', name: 'admin_reservation_transports_')]
#[IsGranted('ROLE_ADMIN')]
class AdminReservationTransportController extends AbstractController
{
    #[Route('', name: 'list')]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        $qb = $em->createQueryBuilder()
            ->select('r')
            ->from(ReservationTransport::class, 'r')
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
            $qb->orderBy('r.id_reservation_transport', 'ASC');
        }
        
        $reservations = $qb->getQuery()->getResult();
        
        return $this->render('admin/reservation_transports/list.html.twig', [
            'reservations' => $reservations,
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
        $reservation = new ReservationTransport();
        $errors = [];
        
        if ($request->isMethod('POST')) {
            $userId = (int) $request->request->get('user');
            $user = $em->getRepository(User::class)->find($userId);
            
            if ($user) {
                $reservation->setUser($user);
            }
            
            $dateStr = $request->request->get('date_reservation');
            if ($dateStr) {
                $date = \DateTime::createFromFormat('Y-m-d', $dateStr);
                if ($date) {
                    $reservation->setDateReservation($date);
                }
            }
            
            $prixTotal = $request->request->get('prix_total', '0');
            $reservation->setPrixTotal($prixTotal);
            
            $statut = $request->request->get('statut', 'EN_ATTENTE');
            $reservation->setStatut($statut);
            
            $phoneNumber = $request->request->get('phone_number');
            if ($phoneNumber) {
                $reservation->setPhoneNumber($phoneNumber);
            }
            
            $transportIds = (array) ($request->request->get('transports') ?? []);
            if (!empty($transportIds)) {
                foreach ($transportIds as $transportId) {
                    $transport = $em->getRepository(TransportLocal::class)->find((int) $transportId);
                    if ($transport) {
                        $reservation->addTransport($transport);
                    }
                }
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
                
                $this->addFlash('success', 'Transport reservation created successfully');
                return $this->redirectToRoute('admin_reservation_transports_show', ['id' => $reservation->getIdReservationTransport()]);
            }
        }
        
        $users = $em->getRepository(User::class)->findAll();
        $availableTransports = $em->getRepository(TransportLocal::class)->findAll();
        
        return $this->render('admin/reservation_transports/form.html.twig', [
            'reservation' => $reservation,
            'users' => $users,
            'availableTransports' => $availableTransports,
            'errors' => $errors,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show')]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $reservation = $em->getRepository(ReservationTransport::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        
        return $this->render('admin/reservation_transports/show.html.twig', [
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
        $reservation = $em->getRepository(ReservationTransport::class)->find($id);
        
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
            
            $dateStr = $request->request->get('date_reservation');
            if ($dateStr) {
                $date = \DateTime::createFromFormat('Y-m-d', $dateStr);
                if ($date) {
                    $reservation->setDateReservation($date);
                }
            }
            
            $prixTotal = $request->request->get('prix_total', '0');
            $reservation->setPrixTotal($prixTotal);
            
            $statut = $request->request->get('statut', 'EN_ATTENTE');
            $reservation->setStatut($statut);
            
            $phoneNumber = $request->request->get('phone_number');
            $reservation->setPhoneNumber($phoneNumber);
            
            $transportIds = (array) ($request->request->get('transports') ?? []);
            $reservation->getTransports()->clear();
            if (!empty($transportIds)) {
                foreach ($transportIds as $transportId) {
                    $transport = $em->getRepository(TransportLocal::class)->find((int) $transportId);
                    if ($transport) {
                        $reservation->addTransport($transport);
                    }
                }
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
                $em->flush();
                
                $this->addFlash('success', 'Transport reservation updated successfully');
                return $this->redirectToRoute('admin_reservation_transports_show', ['id' => $reservation->getIdReservationTransport()]);
            }
        }
        
        $users = $em->getRepository(User::class)->findAll();
        $availableTransports = $em->getRepository(TransportLocal::class)->findAll();
        
        return $this->render('admin/reservation_transports/form.html.twig', [
            'reservation' => $reservation,
            'users' => $users,
            'availableTransports' => $availableTransports,
            'errors' => $errors,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $reservation = $em->getRepository(ReservationTransport::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        
        if ($this->isCsrfTokenValid('delete_' . $id, $request->request->get('_token'))) {
            $em->remove($reservation);
            $em->flush();
            
            $this->addFlash('success', 'Transport reservation deleted successfully');
        }
        
        return $this->redirectToRoute('admin_reservation_transports_list');
    }
}
