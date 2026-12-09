<?php

namespace App\Service;

use App\Entity\Filter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Stockage des fichiers d'un filtre (script p5.js + miniature) sur le disque.
 *
 * Toute lecture passe par safePath() : un nom de fichier venant de la base
 * ne peut jamais faire sortir du dossier d'upload (path traversal).
 */
final class FilterStorage
{
    private const THUMBNAIL_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private string $uploadDirectory;
    private Filesystem $filesystem;

    public function __construct(
        private P5FilterValidator $validator,
        #[Autowire('%app.filter_upload_directory%')]
        string $uploadDirectory,
    ) {
        $this->uploadDirectory = rtrim($uploadDirectory, DIRECTORY_SEPARATOR);
        $this->filesystem = new Filesystem();
    }

    /**
     * Valide puis enregistre les deux fichiers sous des noms aléatoires.
     *
     * @return array{filename: string, thumbnailFilename: string}
     */
    public function store(mixed $filterFile, mixed $thumbnailFile): array
    {
        if (!$filterFile instanceof UploadedFile || !$filterFile->isValid()) {
            throw new BadRequestHttpException('Le fichier du filtre est manquant ou invalide.');
        }
        if (!$thumbnailFile instanceof UploadedFile || !$thumbnailFile->isValid()) {
            throw new BadRequestHttpException('La miniature est manquante ou invalide.');
        }

        if (strtolower($filterFile->getClientOriginalExtension()) !== 'js') {
            throw new BadRequestHttpException('Le fichier du filtre doit être un fichier .js.');
        }

        // Type réel détecté à partir du contenu, pas de l'extension envoyée par le client
        $thumbnailExtension = self::THUMBNAIL_EXTENSIONS[$thumbnailFile->getMimeType()]
            ?? throw new BadRequestHttpException('La miniature doit être une image JPG, PNG ou WEBP.');

        $this->validator->validate($filterFile);

        $filename = bin2hex(random_bytes(16)) . '.js';
        $thumbnailFilename = bin2hex(random_bytes(16)) . '.' . $thumbnailExtension;

        $this->filesystem->mkdir([$this->uploadDirectory, $this->thumbnailDirectory()]);
        $thumbnailFile->move($this->thumbnailDirectory(), $thumbnailFilename);
        $filterFile->move($this->uploadDirectory, $filename);

        return [
            'filename' => $filename,
            'thumbnailFilename' => $thumbnailFilename,
        ];
    }

    public function filterPath(Filter $filter): ?string
    {
        return $this->safePath($this->uploadDirectory, $filter->getFilename());
    }

    public function thumbnailPath(Filter $filter): ?string
    {
        return $this->safePath($this->thumbnailDirectory(), $filter->getThumbnailFilename());
    }

    /**
     * Supprime des fichiers déjà résolus par filterPath()/thumbnailPath().
     */
    public function remove(?string ...$paths): void
    {
        foreach ($paths as $path) {
            if ($path !== null) {
                $this->filesystem->remove($path);
            }
        }
    }

    private function thumbnailDirectory(): string
    {
        return $this->uploadDirectory . DIRECTORY_SEPARATOR . 'thumbnails';
    }

    private function safePath(string $directory, ?string $filename): ?string
    {
        if (!$filename || basename($filename) !== $filename || str_contains($filename, '\\')) {
            return null;
        }

        $directory = realpath($directory);
        if ($directory === false) {
            return null;
        }

        $path = realpath($directory . DIRECTORY_SEPARATOR . $filename);
        if ($path === false || !is_file($path) || !str_starts_with($path, $directory . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }
}
