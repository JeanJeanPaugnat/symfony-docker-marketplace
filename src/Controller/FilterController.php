<?php

namespace App\Controller;

use App\Entity\Filter;
use App\Entity\Like;
use App\Entity\User;
use App\Form\FilterType;
use App\Repository\FilterRepository;
use App\Repository\LikeRepository;
use App\Service\FilterStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

class FilterController extends AbstractController
{
    public function __construct(
        private FilterStorage $storage,
    ) {
    }

    #[Route('/filter/{id}', name: 'app_get_filter', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getFilters(FilterRepository $filterRepository, LikeRepository $likeRepository, int $id): Response
    {
        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }
        $currentUser = $this->getUser();
        $isLiked = $currentUser instanceof User
            && $likeRepository->findOneBy(['filter_id' => $filter, 'user_id' => $currentUser]) !== null;

        return $this->render('filter/show.html.twig', [
            'filter' => $filter,
            'likesCount' => $likeRepository->count(['filter_id' => $filter]),
            'isLiked' => $isLiked,
            'downloadAvailable' => $this->storage->filterPath($filter) !== null,
            'thumbnailAvailable' => $this->storage->thumbnailPath($filter) !== null,
        ]);
    }

    #[Route('/filter/{id}/delete', name: 'app_delete_filter', methods:['POST'], requirements: ['id' => '\d+'])]
    public function deleteFilter(FilterRepository $filterRepository, Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('delete_filter_' . $id, $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $user = $this->getUser();
        if (!$user instanceof User || $filter->getUserId()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Seul le propriétaire peut supprimer ce filtre.');
        }

        $filePath = $this->storage->filterPath($filter);
        $thumbnailPath = $this->storage->thumbnailPath($filter);

        $entityManager->remove($filter);
        $entityManager->flush();

        $this->storage->remove($filePath, $thumbnailPath);

        return $this->redirectToRoute('home_page');
    }

    #[Route('/filter/{id}/like', name: 'app_like_filter', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function likeFilter(FilterRepository $filterRepository, EntityManagerInterface $entityManager, LikeRepository $likeRepository, Request $request, int $id): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User) {
            throw $this->createAccessDeniedException('Connectez-vous pour liker un filtre.');
        }

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('like_filter_' . $id, $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }

        $response = $likeRepository->findOneBy(['filter_id' => $filter, 'user_id' => $currentUser]);
        if($response){
            $entityManager->remove($response);
            $entityManager->flush();
        }else{
            $like = new Like();
            $like->setUserId($currentUser);
            $like->setFilterId($filter);
            $like->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($like);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_get_filter', ['id' => $id]);
    }

    #[Route('/filter/modal', name: 'app_get_modal_filter', methods:'GET')]
    public function renderModal(): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('filter/modal.html.twig');
    }

    #[Route('/filter/{id}/download', name: 'app_download_filter', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function downloadFilter(FilterRepository $filterRepository, EntityManagerInterface $entityManager, int $id): BinaryFileResponse
    {
        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }

        $filePath = $this->storage->filterPath($filter);
        if ($filePath === null) {
            throw $this->createNotFoundException('Filter file not found');
        }

        $filter->setDownloadsCount($filter->getDownloadsCount() + 1);
        $entityManager->flush();

        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($filePath));

        return $response;
    }

    #[Route('/filter/{id}/thumbnail', name: 'app_filter_thumbnail', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function thumbnail(FilterRepository $filterRepository, int $id): BinaryFileResponse
    {
        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }

        $filePath = $this->storage->thumbnailPath($filter);
        if ($filePath === null) {
            throw $this->createNotFoundException('Filter thumbnail not found');
        }

        return new BinaryFileResponse($filePath);
    }

    #[Route('/create-filter', name: 'app_create_filter', methods:'POST')]
    public function createFilters(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Connectez-vous pour publier un filtre.');
        }

        $form = $this->createForm(FilterType::class);
        $form->handleRequest($request);
        $this->assertFormValid($form);

        $storedFiles = $this->storage->store(
            $form->get('filter_file')->getData(),
            $form->get('thumbnail_file')->getData(),
        );

        $newFilter = (new Filter())
            ->setTitle($form->get('title')->getData())
            ->setDescription($form->get('description')->getData())
            ->setThumbnailFilename($storedFiles['thumbnailFilename'])
            ->setFilename($storedFiles['filename'])
            ->setDownloadsCount(0)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setUserId($user);

        $entityManager->persist($newFilter);
        $entityManager->flush();

        return $this->redirectToRoute('home_page');
    }

    #[Route('/filter/{id}/files', name: 'app_update_filter_files', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateFilterFiles(FilterRepository $filterRepository, EntityManagerInterface $entityManager, Request $request, int $id): Response
    {
        $filter = $filterRepository->find($id);
        if (!$filter) {
            throw $this->createNotFoundException('Filter not found');
        }

        $user = $this->getUser();
        if (!$user instanceof User || $filter->getUserId()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Seul le propriétaire du filtre peut modifier ses fichiers.');
        }

        $form = $this->createForm(FilterType::class, null, [
            'with_details' => false,
            'csrf_token_id' => 'filter_files_' . $id,
        ]);
        $form->handleRequest($request);
        $this->assertFormValid($form);

        $oldFilePath = $this->storage->filterPath($filter);
        $oldThumbnailPath = $this->storage->thumbnailPath($filter);
        $storedFiles = $this->storage->store(
            $form->get('filter_file')->getData(),
            $form->get('thumbnail_file')->getData(),
        );

        $filter
            ->setFilename($storedFiles['filename'])
            ->setThumbnailFilename($storedFiles['thumbnailFilename']);
        $entityManager->flush();

        $this->storage->remove($oldFilePath, $oldThumbnailPath);

        return $this->redirectToRoute('app_get_filter', ['id' => $id]);
    }

    private function assertFormValid(FormInterface $form): void
    {
        if (!$form->isSubmitted()) {
            throw new BadRequestHttpException('Formulaire manquant.');
        }
        if (!$form->isValid()) {
            throw new BadRequestHttpException($form->getErrors(true)->current()->getMessage());
        }
    }
}
