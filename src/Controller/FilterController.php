<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Filter;
use App\Repository\FilterRepository;

class FilterController extends AbstractController
{

    // ??
    #[Route('/filter', name: 'app_filter', methods:'POST')]
    public function index(FilterRepository $FilterRepository): Response
    {
        $filters = $FilterRepository->findAll();
        dd($filters);
        
        // return $this->render('filter/index.html.twig', [
        //     'controller_name' => 'FilterController',
        // ]);
        return $this->json($filters);
    }

    #[Route('/filter/{id}', name: 'app_get_filter', methods:'GET')]
    public function getFilters(FilterRepository $FilterRepository, int $id): Response
    {
        $filter = $FilterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }
        dd($filter);
        
        return $this->json($filter);
    }

    #[Route('/create-filter', name: 'app_create_filter', methods:'POST')]
    public function createFilters(FilterRepository $FilterRepository, Request $request, EntityManagerInterface $EntityManagerInterface): Response
    {
        $newFilter = new Filter();
        $newFilter->setTitle($request->request->get('title'));
        $newFilter->setDescription($request->request->get('description'));
        $newFilter->setThumbnailExtension($request->request->get('thumbnail_extension'));
        
        $EntityManagerInterface->persist($newFilter);
        $EntityManagerInterface->flush();
        

        return $this->json([
            'message' => 'Filter created successfully',
            'filter' => $newFilter
        ]);
    }





}