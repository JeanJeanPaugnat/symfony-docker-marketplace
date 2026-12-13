<?php

namespace App\Tests\Controller;

use App\Entity\Filter;
use App\Tests\AppWebTestCase;

final class FilterTest extends AppWebTestCase
{
    public function testLoggedInUserCanPublishAFilter(): void
    {
        $this->client->loginUser($this->createUser());

        $crawler = $this->client->request('GET', '/filter/modal');
        $form = $crawler->selectButton('Publier')->form([
            'title' => 'Mon super filtre',
            'description' => 'Un filtre de test',
        ]);
        $form['filter_file']->upload($this->tempSketch());
        $form['thumbnail_file']->upload($this->tempPng());
        $this->client->submit($form);

        self::assertResponseRedirects('/');
        $filter = $this->em()->getRepository(Filter::class)->findOneBy(['title' => 'Mon super filtre']);
        self::assertNotNull($filter);
        self::assertSame(0, $filter->getDownloadsCount());
        self::assertFileExists($this->uploadDirectory() . '/' . $filter->getFilename());
        self::assertFileExists($this->uploadDirectory() . '/thumbnails/' . $filter->getThumbnailFilename());
    }

    public function testSuspiciousSketchIsRejected(): void
    {
        $this->client->loginUser($this->createUser());

        $crawler = $this->client->request('GET', '/filter/modal');
        $form = $crawler->selectButton('Publier')->form(['title' => 'Malveillant', 'description' => '']);
        $form['filter_file']->upload($this->tempSketch("function setup() { fetch('https://evil.example'); }"));
        $form['thumbnail_file']->upload($this->tempPng());
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, $this->em()->getRepository(Filter::class)->count([]));
    }

    /**
     * Régression : la route appelait Filter::setThumbnailExtension() (inexistante) et renvoyait une 500.
     */
    public function testOwnerCanReplaceTheFiles(): void
    {
        $owner = $this->createUser();
        $filter = $this->createFilter($owner);
        $oldFile = $this->uploadDirectory() . '/' . $filter->getFilename();
        $oldThumbnail = $this->uploadDirectory() . '/thumbnails/' . $filter->getThumbnailFilename();
        $this->client->loginUser($owner);

        $crawler = $this->client->request('GET', '/filter/' . $filter->getId());
        $form = $crawler->selectButton('Enregistrer les fichiers')->form();
        $form['filter_file']->upload($this->tempSketch("function draw() { background(255); }\n"));
        $form['thumbnail_file']->upload($this->tempPng());
        $this->client->submit($form);

        self::assertResponseRedirects('/filter/' . $filter->getId());
        $updated = $this->reload($filter);
        self::assertNotSame($filter->getFilename(), $updated->getFilename());
        self::assertFileExists($this->uploadDirectory() . '/' . $updated->getFilename());
        self::assertFileDoesNotExist($oldFile);
        self::assertFileDoesNotExist($oldThumbnail);
    }

    public function testOnlyTheOwnerCanDeleteAFilter(): void
    {
        $owner = $this->createUser();
        $filter = $this->createFilter($owner);

        // On récupère un formulaire valide (avec son jeton CSRF) en tant que propriétaire...
        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/filter/' . $filter->getId());
        $deleteForm = $crawler->selectButton('Supprimer')->form();

        // ...puis on le soumet en tant qu'un autre utilisateur
        $this->client->loginUser($this->createUser('mallory@example.com', username: 'mallory'));
        $this->client->submit($deleteForm);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->em()->getRepository(Filter::class)->find($filter->getId()));
    }

    public function testOwnerCanDeleteAFilterAndItsFiles(): void
    {
        $owner = $this->createUser();
        $filter = $this->createFilter($owner);
        $file = $this->uploadDirectory() . '/' . $filter->getFilename();
        $this->client->loginUser($owner);

        $crawler = $this->client->request('GET', '/filter/' . $filter->getId());
        $this->client->submit($crawler->selectButton('Supprimer')->form());

        self::assertResponseRedirects('/');
        self::assertNull($this->em()->getRepository(Filter::class)->find($filter->getId()));
        self::assertFileDoesNotExist($file);
    }

    public function testDownloadIncrementsTheCounter(): void
    {
        $filter = $this->createFilter($this->createUser());

        $this->client->request('GET', '/filter/' . $filter->getId() . '/download');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-disposition', 'attachment; filename=' . $filter->getFilename());
        self::assertSame(1, $this->reload($filter)->getDownloadsCount());
    }

    public function testLikeToggles(): void
    {
        $filter = $this->createFilter($this->createUser());
        $this->client->loginUser($this->createUser('bob@example.com', username: 'bob'));

        $crawler = $this->client->request('GET', '/filter/' . $filter->getId());
        $this->client->submit($crawler->filter('button[aria-label="Liker ce filtre"]')->form());
        self::assertCount(1, $this->reload($filter)->getLikes());

        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->filter('button[aria-label="Retirer le like"]')->form());
        self::assertCount(0, $this->reload($filter)->getLikes());
    }
}
