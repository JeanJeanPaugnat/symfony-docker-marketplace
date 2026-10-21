<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Entity\Filter;
use App\Repository\FilterRepository;

class FilterController extends AbstractController
{
    #[Route('/', name: 'app_filter')]
    public function index(FilterRepository $FilterRepository): Response
    {
        $filters = $FilterRepository->findAll();
        dump($filters);


        return $this->render('filter/index.html.twig', [
            'controller_name' => 'FilterController',
        ]);
    }



}