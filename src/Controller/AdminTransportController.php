<?php

namespace App\Controller;

use App\Entity\TransportLocal;
use App\Entity\ReservationTransport;
use App\Entity\Voyage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin/transports', name: 'admin_transports_')]
class AdminTransportController extends AbstractController
{
    #[Route('', name: 'list')]
    public function list(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        // Build QueryBuilder with filters
        $qb = $em->createQueryBuilder()
            ->select('t')
            ->from(TransportLocal::class, 't');
        
        if ($search) {
            $qb->andWhere('LOWER(t.compagnie) LIKE LOWER(:search) OR LOWER(t.type_transport) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('t.date_depart', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('t.date_depart', 'DESC');
        } else {
            $qb->orderBy('t.id_transport', 'ASC');
        }
        
        $transports = $qb->getQuery()->getResult();
        
        return $this->render('admin/transports/list.html.twig', [
            'transports' => $transports,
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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $transport = new TransportLocal();
        $errors = [];
        
        if ($request->isMethod('POST')) {
            $transport->setCompagnie($request->request->get('compagnie', ''));
            $transport->setTypeTransport($request->request->get('type_transport', ''));
            $transport->setPaysDepart($request->request->get('pays_depart', ''));
            $transport->setPaysArrivee($request->request->get('pays_arrivee', ''));
            
            $dateDepart = \DateTime::createFromFormat('Y-m-d', $request->request->get('date_depart', ''));
            if ($dateDepart) {
                $transport->setDateDepart($dateDepart);
            }
            
            $dateRetour = \DateTime::createFromFormat('Y-m-d', $request->request->get('date_retour', ''));
            if ($dateRetour) {
                $transport->setDateRetour($dateRetour);
            }
            
            $transport->setPrix($request->request->get('prix', '0'));
            $transport->setNbrPlaces((int) $request->request->get('nbr_places', 10));
            
            $voyageId = (int) $request->request->get('voyage');
            if ($voyageId > 0) {
                $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                if ($voyage) {
                    $transport->setVoyage($voyage);
                }
            }
            
            $violations = $validator->validate($transport);
            if (count($violations) > 0) {
                foreach ($violations as $violation) {
                    $propertyPath = $violation->getPropertyPath();
                    if (!isset($errors[$propertyPath])) {
                        $errors[$propertyPath] = [];
                    }
                    $errors[$propertyPath][] = $violation->getMessage();
                }
            } else {
                $em->persist($transport);
                $em->flush();
                $this->addFlash('success', 'Transport created successfully');
                return $this->redirectToRoute('admin_transports_list');
            }
        }
        
        $voyages = $em->getRepository(Voyage::class)->findAll();
        
        return $this->render('admin/transports/create.html.twig', [
            'transport' => $transport,
            'voyages' => $voyages,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            $transport->setCompagnie($request->request->get('compagnie', $transport->getCompagnie()));
            $transport->setTypeTransport($request->request->get('type_transport', $transport->getTypeTransport()));
            $transport->setPaysDepart($request->request->get('pays_depart', $transport->getPaysDepart()));
            $transport->setPaysArrivee($request->request->get('pays_arrivee', $transport->getPaysArrivee()));
            
            $dateDepart = \DateTime::createFromFormat('Y-m-d', $request->request->get('date_depart', ''));
            if ($dateDepart) {
                $transport->setDateDepart($dateDepart);
            }
            
            $dateRetour = \DateTime::createFromFormat('Y-m-d', $request->request->get('date_retour', ''));
            if ($dateRetour) {
                $transport->setDateRetour($dateRetour);
            }
            
            $transport->setPrix($request->request->get('prix', $transport->getPrix()));
            $transport->setNbrPlaces((int) $request->request->get('nbr_places', $transport->getNbrPlaces()));
            
            $voyageId = (int) $request->request->get('voyage');
            if ($voyageId > 0) {
                $voyage = $em->getRepository(Voyage::class)->find($voyageId);
                if ($voyage) {
                    $transport->setVoyage($voyage);
                }
            }
            
            $violations = $validator->validate($transport);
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
                $this->addFlash('success', 'Transport updated successfully');
                return $this->redirectToRoute('admin_transports_show', ['id' => $id]);
            }
        }
        
        $voyages = $em->getRepository(Voyage::class)->findAll();
        
        return $this->render('admin/transports/edit.html.twig', [
            'transport' => $transport,
            'voyages' => $voyages,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}', name: 'show')]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }
        
        // Get reservations for this transport
        $reservations = $em->getRepository(ReservationTransport::class)
            ->createQueryBuilder('r')
            ->join('r.transports', 't')
            ->where('t.id_transport = :transportId')
            ->setParameter('transportId', $id)
            ->orderBy('r.date_reservation', 'DESC')
            ->getQuery()
            ->getResult();
        
        return $this->render('admin/transports/show.html.twig', [
            'transport' => $transport,
            'reservations' => $reservations,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(int $id, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }
        
        $em->remove($transport);
        $em->flush();
        
        $this->addFlash('success', 'Transport deleted successfully');
        return $this->redirectToRoute('admin_transports_list');
    }
}
