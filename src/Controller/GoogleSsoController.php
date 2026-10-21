<?php

declare(strict_types=1);

namespace App\Controller;


use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;


class GoogleSsoController extends AbstractController
{
    /**
     * Route de départ (START) :
     * Redirige le navigateur de l'utilisateur directement vers la page de consentement Google.
     */
    #[Route('/connect/google', name: 'connect_google_start', methods: ['GET'])]
    public function connect(ClientRegistry $clientRegistry): RedirectResponse
    {
        return $clientRegistry
            ->getClient('google')
            ->redirect([
                'email',
                'profile',
                ',
            ]);
    }

    /**
     * Route de retour (CHECK) :
     * Google renvoie l'utilisateur ici avec ?code=...
     * - Si le compte existe : on le connecte.
     * - Si le compte n'existe pas : on crée l'utilisateur avec ses infos Google.
     * - Pose des cookies d'authentification (BEARER & session_token).
     * - Redirection fluide vers l'application Front-end (Next.js).
     */
    #[Route('/connect/google/check', name: 'connect_google_check', methods: ['GET'])]
    public function connectCheck(Request $request, ClientRegistry $clientRegistry): Response {
        $client = $clientRegistry->getClient('google');

        try {
            $user = $client->fetchUser();

            // do something with all this new power!
            // e.g. $name = $user->getFirstName();
            var_dump($user); die;
            // ...
        } catch (IdentityProviderException $e) {
            // something went wrong!
            // probably you should return the reason to the user
            var_dump($e->getMessage()); die;
        }
    
    }
}
