<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

use App\Service\P5FilterValidator;

use App\Entity\Filter;
use App\Entity\User;
use App\Entity\Like;
use App\Repository\FilterRepository;
use App\Repository\LikeRepository;

class FilterController extends AbstractController
{
    // Le validateur est injecté une seule fois ici, puis accessible via $this->validator
    public function __construct(
        private P5FilterValidator $validator,
    ) {
    }

    #[Route('/filter', name: 'app_filter', methods:'POST')]
    public function index(FilterRepository $FilterRepository): Response
    {
        $filters = $FilterRepository->findAll();
        
        // return $this->render('filter/index.html.twig', [
        //     'controller_name' => 'FilterController',
        // ]);
        return $this->json($filters);
    }

    #[Route('/filter/{id}', name: 'app_get_filter', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getFilters(FilterRepository $FilterRepository, LikeRepository $likeRepository, int $id): Response
    {
        $filter = $FilterRepository->find($id);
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
            'downloadAvailable' => $this->getDownloadPath($filter) !== null,
            'thumbnailAvailable' => $this->getThumbnailPath($filter) !== null,
        ]);
    }

    #[Route('/filter/{id}/delete', name: 'app_delete_filter', methods:['POST'], requirements: ['id' => '\d+'])]
    public function deleteFilter(FilterRepository $FilterRepository, Request $request, EntityManagerInterface $entityManager, int $id): Response
    {

        $filter = $FilterRepository->find($id);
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

        $filePath = $this->getDownloadPath($filter);
        $thumbnailPath = $this->getThumbnailPath($filter);

        $entityManager->remove($filter);
        $entityManager->flush();

        $filesystem = new Filesystem();
        if ($filePath !== null) {
            $filesystem->remove($filePath);
        }
        if ($thumbnailPath !== null) {
            $filesystem->remove($thumbnailPath);
        }

        return $this->redirectToRoute('home_page');
    }

    #[Route('/filter/{id}/like', name: 'app_like_filter', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function likeFilter(FilterRepository $FilterRepository, EntityManagerInterface $entityManager, LikeRepository $likeRepository, int $id): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User) {
            throw $this->createAccessDeniedException('Connectez-vous pour liker un filtre.');
        }

        $filter = $FilterRepository->find($id);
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

        $filePath = $this->getDownloadPath($filter);
        if ($filePath === null) {
            throw $this->createNotFoundException('Filter file not found');
        }

        $filter->setDownloadsCount(($filter->getDownloadsCount() ?? 0) + 1);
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

        $filePath = $this->getThumbnailPath($filter);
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

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('create_filter', $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $title = $request->request->get('title');
        $description = $request->request->get('description');

        if (!is_string($title) || trim($title) === '') {
            throw new BadRequestHttpException('Le titre du filtre est obligatoire.');
        }
        if ($description !== null && !is_string($description)) {
            throw new BadRequestHttpException('La description du filtre est invalide.');
        }

        $uploadedFiles = $this->storeUploadedFiles($request);

        $newFilter = (new Filter())
            ->setTitle(trim($title))
            ->setDescription($description)
            ->setThumbnailFilename($uploadedFiles['thumbnailFilename'])
            ->setFilename($uploadedFiles['filename'])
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

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('filter_files_' . $id, $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $oldFilePath = $this->getDownloadPath($filter);
        $oldThumbnailPath = $this->getThumbnailPath($filter);
        $uploadedFiles = $this->storeUploadedFiles($request);

        $filter
            ->setFilename($uploadedFiles['filename'])
            ->setThumbnailFilename($uploadedFiles['thumbnailFilename'])
            ->setThumbnailExtension($uploadedFiles['thumbnailExtension']);
        $entityManager->flush();

        $filesystem = new Filesystem();
        if ($oldFilePath !== null) {
            $filesystem->remove($oldFilePath);
        }
        if ($oldThumbnailPath !== null) {
            $filesystem->remove($oldThumbnailPath);
        }


        return $this->redirectToRoute('app_get_filter', ['id' => $id]);
    }

    /**
     * @return array{filename: string, thumbnailFilename: string, thumbnailExtension: string, warnings: string[]}
     */
    private function storeUploadedFiles(Request $request): array
    {
        $filterFile = $request->files->get('filter_file');
        $thumbnailFile = $request->files->get('thumbnail_file');

        if (!$filterFile instanceof UploadedFile || !$filterFile->isValid()) {
            throw new BadRequestHttpException('Le fichier du filtre est manquant ou invalide.');
        }
        if (!$thumbnailFile instanceof UploadedFile || !$thumbnailFile->isValid()) {
            throw new BadRequestHttpException('La miniature est manquante ou invalide.');
        }

        $filterExtension = strtolower($filterFile->getClientOriginalExtension());
        if (!in_array($filterExtension, ['js'], true)) {
            throw new BadRequestHttpException('Le fichier du filtre doit être un fichier .js.');
        }


        $thumbnailExtension = match ($thumbnailFile->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new BadRequestHttpException('La miniature doit être une image JPG, PNG ou WEBP.'),
        };

        $filename = bin2hex(random_bytes(16)) . '.' . $filterExtension;
        $thumbnailFilename = bin2hex(random_bytes(16)) . '.' . $thumbnailExtension;
        $uploadDirectory = $this->getUploadDirectory();
        $thumbnailDirectory = $uploadDirectory . DIRECTORY_SEPARATOR . 'thumbnails';
        (new Filesystem())->mkdir([$uploadDirectory, $thumbnailDirectory]);

        $warnings = $this->validator->validate($filterFile);

        $thumbnailFile->move($thumbnailDirectory, $thumbnailFilename);
        $filterFile->move($uploadDirectory, $filename);

        return [
            'filename' => $filename,
            'thumbnailFilename' => $thumbnailFilename,
            'thumbnailExtension' => '.' . $thumbnailExtension,
            'warnings' => $warnings,
        ];
    }

    private function getDownloadPath(Filter $filter): ?string
    {
        $filename = $filter->getFilename();
        if (!$filename || basename($filename) !== $filename || str_contains($filename, '\\')) {
            return null;
        }

        $uploadDirectory = realpath($this->getUploadDirectory());
        if ($uploadDirectory === false) {
            return null;
        }

        $filePath = realpath($uploadDirectory . DIRECTORY_SEPARATOR . $filename);
        if ($filePath === false || !is_file($filePath) || !str_starts_with($filePath, $uploadDirectory . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $filePath;
    }

    private function getThumbnailPath(Filter $filter): ?string
    {
        $filename = $filter->getThumbnailFilename();
        if (!$filename || basename($filename) !== $filename || str_contains($filename, '\\')) {
            return null;
        }

        $thumbnailDirectory = realpath($this->getUploadDirectory() . DIRECTORY_SEPARATOR . 'thumbnails');
        if ($thumbnailDirectory === false) {
            return null;
        }

        $filePath = realpath($thumbnailDirectory . DIRECTORY_SEPARATOR . $filename);
        if ($filePath === false || !is_file($filePath) || !str_starts_with($filePath, $thumbnailDirectory . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $filePath;
    }

    private function getUploadDirectory(): string
    {
        return rtrim($this->getParameter('app.filter_upload_directory'), DIRECTORY_SEPARATOR);
    }
}