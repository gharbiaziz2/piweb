<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\ReservationVoyage;
use App\Entity\ReservationTransport;
use App\Entity\ReservationChambre;
use App\Entity\ReservationActivite;
use App\Entity\Forum;
use App\Entity\Voyage;
use App\Entity\Destination;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function dashboard(EntityManagerInterface $em): Response
    {
        // Count total users
        $totalUsers = $em->getRepository(User::class)->count([]);
        
        // Calculate total revenue from all reservation types
        $voyageRevenue = (float) $em->createQueryBuilder()
            ->select('COALESCE(SUM(r.montant_total), 0)')
            ->from(ReservationVoyage::class, 'r')
            ->getQuery()
            ->getSingleScalarResult();
        
        $transportRevenue = (float) $em->createQueryBuilder()
            ->select('COALESCE(SUM(r.prix_total), 0)')
            ->from(ReservationTransport::class, 'r')
            ->getQuery()
            ->getSingleScalarResult();
        
        $chambreRevenue = (float) $em->createQueryBuilder()
            ->select('COALESCE(SUM(r.prix_total), 0)')
            ->from(ReservationChambre::class, 'r')
            ->getQuery()
            ->getSingleScalarResult();
        
        $activiteRevenue = (float) $em->createQueryBuilder()
            ->select('COALESCE(SUM(r.montant_total), 0)')
            ->from(ReservationActivite::class, 'r')
            ->getQuery()
            ->getSingleScalarResult();
        
        $totalRevenue = $voyageRevenue + $transportRevenue + $chambreRevenue + $activiteRevenue;
        
        // Count total bookings
        $voyageBookings = $em->getRepository(ReservationVoyage::class)->count([]);
        $transportBookings = $em->getRepository(ReservationTransport::class)->count([]);
        $chambreBookings = $em->getRepository(ReservationChambre::class)->count([]);
        $activiteBookings = $em->getRepository(ReservationActivite::class)->count([]);
        $totalBookings = $voyageBookings + $transportBookings + $chambreBookings + $activiteBookings;
        
        // Count forum discussions
        $forumCount = $em->getRepository(Forum::class)->count([]);
        
        // Get recent bookings (5 most recent voyage reservations)
        $recentBookings = $em->getRepository(ReservationVoyage::class)
            ->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->leftJoin('r.voyage', 'v')
            ->addSelect('u', 'v')
            ->orderBy('r.date_reservation', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        // Get popular voyage types based on reservation count
        $popularVoyages = $em->createQueryBuilder()
            ->select('v.type_voyage, COUNT(r.id_reservation_voyage) as reservation_count')
            ->from(Voyage::class, 'v')
            ->leftJoin(ReservationVoyage::class, 'r', 'WITH', 'v.id_voyage = r.voyage')
            ->groupBy('v.type_voyage')
            ->orderBy('reservation_count', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        return $this->render('admin/dashboard.html.twig', [
            'route' => 'admin_dashboard',
            'totalUsers' => $totalUsers,
            'totalRevenue' => $totalRevenue,
            'totalBookings' => $totalBookings,
            'forumCount' => $forumCount,
            'recentBookings' => $recentBookings,
            'popularVoyages' => $popularVoyages,
        ]);
    }

    #[Route('/users', name: 'admin_users')]
    public function users(Request $request, EntityManagerInterface $entityManager): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $sort = $request->query->get('sort', '');
        
        // Build QueryBuilder with filters
        $qb = $entityManager->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u');
        
        if ($search) {
            $qb->andWhere('LOWER(u.email) LIKE LOWER(:search) OR LOWER(u.firstName) LIKE LOWER(:search) OR LOWER(u.lastName) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%');
        }
        
        // Sort ordering
        if ($sort === 'oldest') {
            $qb->orderBy('u.createdAt', 'ASC');
        } elseif ($sort === 'newest') {
            $qb->orderBy('u.createdAt', 'DESC');
        } else {
            $qb->orderBy('u.email', 'ASC');
        }
        
        $users = $qb->getQuery()->getResult();
        
        return $this->render('admin/users.html.twig', [
            'users' => $users,
            'search' => $search,
            'sort' => $sort,
            'route' => 'admin_users',
        ]);
    }

    #[Route('/tables', name: 'admin_tables')]
    public function tables(): Response
    {
        return $this->render('admin/users.html.twig', [
            'route' => 'admin_tables',
        ]);
    }

    #[Route('/forms', name: 'admin_forms')]
    public function forms(): Response
    {
        return $this->render('admin/forms.html.twig', [
            'route' => 'admin_forms',
        ]);
    }

    #[Route('/profile', name: 'admin_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        $form = $this->createFormBuilder($user)
            ->add('firstName', TextType::class, [
                'label' => 'First Name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Last Name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email Address',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Phone Number',
                'required' => false,
                'attr' => ['class' => 'form-control'],
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Address',
                'required' => false,
                'attr' => ['class' => 'form-control'],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save Changes',
                'attr' => ['class' => 'btn btn-primary radius-15'],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Profile updated successfully!');

                return $this->redirectToRoute('admin_profile');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Error updating profile: ' . $e->getMessage());
            }
        }

        return $this->render('admin/profile.html.twig', [
            'user' => $user,
            'form' => $form,
            'route' => 'admin_profile',
        ]);
    }
}
