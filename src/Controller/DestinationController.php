<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Destination;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DestinationController extends AbstractController
{
    #[Route('/destinations', name: 'app_destinations')]
    #[Route('/destination', name: 'app_destination')]
    public function list(EntityManagerInterface $em): Response
    {
        $destinationRepo = $em->getRepository(Destination::class);
        $destinations = $destinationRepo->findAll();
        
        return $this->render('front/destination.html.twig', [
            'destinations' => $destinations,
        ]);
    }

    #[Route('/destinations/{id}', name: 'app_destination_show')]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $destination = $em->getRepository(Destination::class)->find($id);
        if (!$destination) {
            throw $this->createNotFoundException('Destination not found');
        }
        return $this->render('front/destination_detail.html.twig', [
            'destination' => $destination,
        ]);
    }
}
