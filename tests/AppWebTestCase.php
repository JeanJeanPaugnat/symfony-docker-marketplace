<?php

namespace App\Tests;

use App\Entity\Filter;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base des tests fonctionnels : base de test vidée et dossier d'upload
 * de test nettoyé avant chaque test, plus quelques fabriques d'objets.
 */
abstract class AppWebTestCase extends WebTestCase
{
    protected const PASSWORD = 'motdepasse-de-test';

    protected const VALID_SKETCH = "function setup() {\n  createCanvas(400, 400);\n}\n\nfunction draw() {\n  background(220);\n}\n";

    // Plus petit PNG valide (1x1 pixel)
    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Le CSRF "stateless" (connexion, inscription) vérifie l'origine, comme le ferait un navigateur
        $this->client->setServerParameter('HTTP_ORIGIN', 'http://localhost');

        $connection = $this->em()->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['`like`', 'follow', 'filter', 'user'] as $table) {
            $connection->executeStatement('TRUNCATE TABLE ' . $table);
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        (new Filesystem())->remove($this->uploadDirectory());
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function uploadDirectory(): string
    {
        return static::getContainer()->getParameter('app.filter_upload_directory');
    }

    protected function createUser(
        string $email = 'alice@example.com',
        bool $verified = true,
        ?\DateTimeImmutable $inactivatedAt = null,
        string $username = 'alice',
    ): User {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new User())
            ->setEmail($email)
            ->setUsername($username)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setCguValidatedAt(new \DateTimeImmutable())
            ->setIsVerified($verified)
            ->setInactivatedAt($inactivatedAt);
        $user->setPassword($hasher->hashPassword($user, self::PASSWORD));

        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    protected function createFilter(User $owner, string $title = 'Mon filtre', ?\DateTimeImmutable $createdAt = null): Filter
    {
        $filesystem = new Filesystem();
        $filename = bin2hex(random_bytes(16)) . '.js';
        $thumbnailFilename = bin2hex(random_bytes(16)) . '.png';
        $filesystem->dumpFile($this->uploadDirectory() . '/' . $filename, self::VALID_SKETCH);
        $filesystem->dumpFile($this->uploadDirectory() . '/thumbnails/' . $thumbnailFilename, base64_decode(self::PNG_1PX));

        $filter = (new Filter())
            ->setTitle($title)
            ->setDescription('Description')
            ->setFilename($filename)
            ->setThumbnailFilename($thumbnailFilename)
            ->setDownloadsCount(0)
            ->setCreatedAt($createdAt ?? new \DateTimeImmutable())
            ->setUserId($owner);

        $this->em()->persist($filter);
        $this->em()->flush();

        return $filter;
    }

    /**
     * Crée un fichier temporaire à envoyer dans un champ <input type="file">.
     */
    protected function tempFile(string $content, string $extension): string
    {
        $path = sys_get_temp_dir() . '/' . bin2hex(random_bytes(8)) . '.' . $extension;
        file_put_contents($path, $content);

        return $path;
    }

    protected function tempSketch(string $code = self::VALID_SKETCH): string
    {
        return $this->tempFile($code, 'js');
    }

    protected function tempPng(): string
    {
        return $this->tempFile(base64_decode(self::PNG_1PX), 'png');
    }

    protected function reload(object $entity): object
    {
        $this->em()->clear();

        return $this->em()->find($entity::class, $entity->getId());
    }
}
