<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\AppWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ProfileTest extends AppWebTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser('alice@example.com');
        $this->client->loginUser($this->user);
    }

    public function testUsernameCanBeChangedWithoutPassword(): void
    {
        $this->submitProfile(['username' => 'Alice Bis']);

        self::assertResponseRedirects('/profile');
        self::assertSame('Alice Bis', $this->reload($this->user)->getUsername());
    }

    public function testBlankUsernameIsRejected(): void
    {
        $this->submitProfile(['username' => '   ']);

        $this->assertProfileError("Le nom d'utilisateur est obligatoire.");
        self::assertSame('alice', $this->reload($this->user)->getUsername());
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->submitProfile(['email' => 'pas-un-email', 'previousPassword' => self::PASSWORD]);

        $this->assertProfileError("L'adresse e-mail n'est pas valide.");
    }

    public function testEmailChangeRequiresCurrentPassword(): void
    {
        $this->submitProfile(['email' => 'nouveau@example.com']);

        $this->assertProfileError('Saisis ton mot de passe actuel');
        self::assertSame('alice@example.com', $this->reload($this->user)->getEmail());
    }

    public function testEmailChangeWithWrongPasswordIsRejected(): void
    {
        $this->submitProfile(['email' => 'nouveau@example.com', 'previousPassword' => 'mauvais']);

        $this->assertProfileError('Le mot de passe actuel est incorrect.');
    }

    public function testEmailAlreadyUsedIsRejected(): void
    {
        $this->createUser('pris@example.com', username: 'autre');

        $this->submitProfile(['email' => 'pris@example.com', 'previousPassword' => self::PASSWORD]);

        $this->assertProfileError('déjà utilisée');
    }

    public function testEmailChangeKeepsTheUserLoggedIn(): void
    {
        $this->submitProfile(['email' => 'nouveau@example.com', 'previousPassword' => self::PASSWORD]);

        self::assertResponseRedirects('/profile');
        self::assertSame('nouveau@example.com', $this->reload($this->user)->getEmail());

        // Avant la correction, la session était fermée ici (l'identifiant avait changé)
        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testNewPasswordWithoutCurrentPasswordIsRejected(): void
    {
        $this->submitProfile(['newPassword' => 'nouveau-motdepasse']);

        $this->assertProfileError('Saisis ton mot de passe actuel');
    }

    public function testPasswordChangeKeepsTheUserLoggedIn(): void
    {
        $this->submitProfile(['previousPassword' => self::PASSWORD, 'newPassword' => 'nouveau-motdepasse']);

        self::assertResponseRedirects('/profile');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($this->reload($this->user), 'nouveau-motdepasse'));

        $this->client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testTooShortNewPasswordIsRejected(): void
    {
        $this->submitProfile(['previousPassword' => self::PASSWORD, 'newPassword' => 'court']);

        $this->assertProfileError('au moins 8 caractères');
    }

    /**
     * @param array<string, string> $values
     */
    private function submitProfile(array $values): void
    {
        $crawler = $this->client->request('GET', '/profile/edit');
        $form = $crawler->selectButton('Enregistrer')->form($values);
        $this->client->submit($form);
    }

    private function assertProfileError(string $message): void
    {
        self::assertResponseRedirects('/profile/edit');
        $this->client->followRedirect();
        self::assertSelectorTextContains('dialog', $message);
    }
}
