<?php

namespace App\Controller;

use App\Repository\FilterRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home_page')]
    public function index(FilterRepository $filterRepository, Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));

        return $this->render('home.html.twig', [
            'filters' => $filterRepository->findLatestPaginated($page),
        ]);
    }
}
