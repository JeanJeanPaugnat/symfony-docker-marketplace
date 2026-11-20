<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('/user/{id}', name: 'app_user_profile', methods: ['GET'])]
    public function getUserById(UserRepository $userRepository, int $id): Response
    {
        $user = $userRepository->find($id);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        $currentUser = $this->getUser();

        return $this->render('profile/index.html.twig', [
            'profileUser' => $user,
            'isOwnProfile' => $currentUser !== null && $currentUser->getUserIdentifier() === $user->getUserIdentifier(),
        ]);
    }
}