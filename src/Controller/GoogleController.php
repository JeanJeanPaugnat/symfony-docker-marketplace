<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Exception\OAuth2ClientException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccountStatusException;

class GoogleController extends AbstractController
{
    #[Route('/connect/google', name: 'connect_google_start')]
    public function connectAction(ClientRegistry $clientRegistry): RedirectResponse
    {
        // Redirige vers Google
        return $clientRegistry
            ->getClient('google')
            ->redirect(['profile', 'email'], []);
    }

    #[Route('/connect/google/check', name: 'connect_google_check')]
    public function connectCheckAction(
        ClientRegistry $clientRegistry,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        Security $security,
        LoggerInterface $logger,
    ): Response {
        /** @var \KnpU\OAuth2ClientBundle\Client\Provider\GoogleClient $client */
        $client = $clientRegistry->getClient('google');

        try {
            /** @var \League\OAuth2\Client\Provider\GoogleUser $googleUser */
            $googleUser = $client->fetchUser();
        } catch (IdentityProviderException|OAuth2ClientException $e) {
            // OAuth2ClientException : l'utilisateur a annulé sur Google, ou state invalide
            // Le détail technique va dans les logs, pas à l'utilisateur
            $logger->warning('Google OAuth failed', ['exception' => $e]);
            $this->addFlash('error', 'La connexion avec Google a échoué, réessaie.');

            return $this->redirectToRoute('app_login');
        }

        $email = $googleUser->getEmail();
        if (!$email) {
            $this->addFlash('error', 'Google n\'a pas transmis d\'adresse email.');

            return $this->redirectToRoute('app_login');
        }

        $user = $userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $username = trim($googleUser->getFirstName() . ' ' . $googleUser->getLastName());
            if ($username === '') {
                $username = strstr($email, '@', true);
            }

            $now = new \DateTimeImmutable();

            $user = new User();
            $user->setEmail($email);
            $user->setUsername($username);
            $user->setCreatedAt($now);
            $user->setCguValidatedAt($now);
            $user->setIsVerified(true);

            $entityManager->persist($user);
        }

        // Google a vérifié cette adresse : un compte créé par formulaire mais jamais confirmé l'est maintenant
        $user->setIsVerified(true);
        $entityManager->flush();

        // On connecte l'utilisateur sur le firewall "main" (le UserChecker refuse les comptes désactivés)
        try {
            $security->login($user, 'form_login', 'main');
        } catch (AccountStatusException $e) {
            $this->addFlash('error', $e->getMessageKey());

            return $this->redirectToRoute('app_login');
        }

        return $this->redirectToRoute('home_page');
    }
}
