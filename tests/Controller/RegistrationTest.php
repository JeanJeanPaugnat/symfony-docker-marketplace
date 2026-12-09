<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\AppWebTestCase;

final class RegistrationTest extends AppWebTestCase
{
    public function testRegistrationThenEmailConfirmationWithoutBeingLoggedIn(): void
    {
        $this->register('bob@example.com', 'motdepasse-solide');

        self::assertResponseRedirects('/login');
        self::assertEmailCount(1);

        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'bob@example.com']);
        self::assertNotNull($user);
        self::assertFalse($user->isVerified());

        // Le lien de l'e-mail doit fonctionner sans être connecté
        // (avant, il exigeait une connexion, impossible pour un compte non vérifié)
        $html = (string) self::getMailerMessage()->getHtmlBody();
        self::assertSame(1, preg_match('/href="([^"]+verify\/email[^"]+)"/', $html, $matches));
        $this->client->request('GET', html_entity_decode($matches[1]));

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Ton adresse e-mail est confirmée');
        self::assertTrue($this->reload($user)->isVerified());
    }

    public function testTamperedConfirmationLinkIsRejected(): void
    {
        $this->register('bob@example.com', 'motdepasse-solide');
        $html = (string) self::getMailerMessage()->getHtmlBody();
        preg_match('/href="([^"]+verify\/email[^"]+)"/', $html, $matches);

        $this->client->request('GET', str_replace('signature=', 'signature=x', html_entity_decode($matches[1])));

        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'bob@example.com']);
        self::assertFalse($user->isVerified());
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->register('pas-un-email', 'motdepasse-solide');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em()->getRepository(User::class)->count([]));
    }

    public function testShortPasswordIsRejected(): void
    {
        $this->register('bob@example.com', 'court');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em()->getRepository(User::class)->count([]));
    }

    private function register(string $email, string $password): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->filter('form button[type=submit]')->form([
            'registration_form[email]' => $email,
            'registration_form[username]' => 'bob',
            'registration_form[plainPassword]' => $password,
        ]);
        $form['registration_form[agreeTerms]']->tick();
        $this->client->submit($form);
    }
}
