<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\FilterRepository;

class HomeController extends AbstractController
{
    #[Route('/home', name: 'home_page')]
    public function index(FilterRepository $FilterRepository): Response
    {
        
        $filters = $FilterRepository->findAll();
        // dd($filters);


        return $this->render('home.html.twig', [
            'filters' => $filters,

        ]);
    }
}