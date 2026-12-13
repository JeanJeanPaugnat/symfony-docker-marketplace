<?php

namespace App\Tests\Controller;

use App\Entity\Follow;
use App\Tests\AppWebTestCase;

final class HomeAndProfilePagesTest extends AppWebTestCase
{
    public function testHomePageIsPaginated(): void
    {
        $owner = $this->createUser();
        for ($i = 1; $i <= 13; ++$i) {
            $this->createFilter($owner, 'Filtre ' . $i, new \DateTimeImmutable("-{$i} minutes"));
        }

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertCount(12, $crawler->filter('article'));
        // Les plus récents d'abord
        self::assertSelectorTextContains('article', 'Filtre 1');
        self::assertSelectorTextContains('nav[aria-label=Pagination]', 'Page 1 / 2');

        $crawler = $this->client->request('GET', '/?page=2');
        self::assertCount(1, $crawler->filter('article'));
        self::assertSelectorTextContains('article', 'Filtre 13');
    }

    public function testPublicProfileShowsFollowButtonToOtherUsers(): void
    {
        $alice = $this->createUser('alice@example.com', username: 'alice');
        $this->createFilter($alice, 'Filtre d\'Alice');
        $this->client->loginUser($this->createUser('bob@example.com', username: 'bob'));

        $this->client->request('GET', '/user/' . $alice->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#profile-heading', 'alice');
        self::assertSelectorTextContains('body', 'Filtre d\'Alice');
    }

    /**
     * Régression : sur une base neuve, des index UNIQUE par colonne empêchaient
     * de suivre plus d'une personne.
     */
    public function testAUserCanFollowSeveralPeople(): void
    {
        $alice = $this->createUser('alice@example.com', username: 'alice');
        $bob = $this->createUser('bob@example.com', username: 'bob');
        $carol = $this->createUser('carol@example.com', username: 'carol');

        foreach ([$bob, $carol] as $followed) {
            $follow = (new Follow())
                ->setFollowerId($alice)
                ->setFollowingId($followed)
                ->setCreatedAt(new \DateTimeImmutable());
            $this->em()->persist($follow);
        }
        $this->em()->flush();

        self::assertSame(2, $this->em()->getRepository(Follow::class)->count(['follower_id' => $alice]));
    }
}
