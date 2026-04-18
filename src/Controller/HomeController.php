<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('front/home.html.twig', [
            'route' => 'app_home',
        ]);
    }

    #[Route('/about', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('front/about.html.twig', [
            'route' => 'app_about',
        ]);
    }

    #[Route('/destination', name: 'app_destination')]
    public function destination(): Response
    {
        return $this->render('front/destination.html.twig', [
            'route' => 'app_destination',
        ]);
    }

    #[Route('/blog', name: 'app_blog')]
    public function blog(): Response
    {
        return $this->render('front/blog.html.twig', [
            'route' => 'app_blog',
        ]);
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(): Response
    {
        return $this->render('front/contact.html.twig', [
            'route' => 'app_contact',
        ]);
    }
}
