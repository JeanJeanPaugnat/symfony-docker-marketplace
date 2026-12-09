<?php

namespace App\Tests\Controller;

use App\Tests\AppWebTestCase;

final class SecurityTest extends AppWebTestCase
{
    public function testVerifiedUserCanLogIn(): void
    {
        $this->createUser('alice@example.com');

        $this->logIn('alice@example.com');

        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testUnverifiedUserCannotLogIn(): void
    {
        $this->createUser('alice@example.com', verified: false);

        $this->logIn('alice@example.com');

        self::assertSelectorTextContains('body', 'Confirme ton adresse e-mail');
        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    public function testDeactivatedUserCannotLogIn(): void
    {
        $this->createUser('alice@example.com', inactivatedAt: new \DateTimeImmutable('-1 day'));

        $this->logIn('alice@example.com');

        self::assertSelectorTextContains('body', 'Ce compte a été désactivé.');
    }

    public function testDeactivationInTheFutureDoesNotBlockLogin(): void
    {
        $this->createUser('alice@example.com', inactivatedAt: new \DateTimeImmutable('+1 day'));

        $this->logIn('alice@example.com');

        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testUserDeactivatedWhileLoggedInIsLoggedOut(): void
    {
        $user = $this->createUser('alice@example.com');
        $this->client->loginUser($user);
        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();

        $user->setInactivatedAt(new \DateTimeImmutable('-1 minute'));
        $this->em()->flush();

        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Ce compte a été désactivé.');

        $this->client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    public function testAdminIsReservedToAdmins(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testDebugMailRouteIsGone(): void
    {
        $this->client->request('GET', '/send-mail');

        self::assertResponseStatusCodeSame(404);
    }

    private function logIn(string $email): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form button[type=submit]')->form([
            '_username' => $email,
            '_password' => self::PASSWORD,
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();
    }
}
