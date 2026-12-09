<?php

namespace App\Controller;

use App\Entity\Follow;
use App\Entity\User;
use App\Repository\FollowRepository;
use App\Repository\UserRepository;
use App\Service\ProfileViewBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('/user/{id}', name: 'app_user_profile', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getUserById(UserRepository $userRepository, ProfileViewBuilder $profileViewBuilder, int $id): Response
    {
        $user = $userRepository->find($id);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        $currentUser = $this->getUser();

        return $this->render('profile/index.html.twig', $profileViewBuilder->build(
            $user,
            $currentUser instanceof User ? $currentUser : null,
        ));
    }

    #[Route('/user/{id}/follow', name:'app_follow_user', methods:['POST'], requirements: ['id' => '\d+'])]
    public function followUser(UserRepository $userRepository, EntityManagerInterface $entityManager, FollowRepository $followRepository, Request $request, int $id): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User) {
            throw $this->createAccessDeniedException('Connectez-vous pour vous abonner à un utilisateur.');
        }

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('follow_user_' . $id, $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }
        
        $user = $userRepository->find($id);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        if ($currentUser->getId() === $user->getId()){
            throw $this->createAccessDeniedException('Cannot subscribe to your own account');
        }

        $response = $followRepository->findOneBy(['follower_id' => $currentUser, 'following_id' => $user]);
        if($response){
            $entityManager->remove($response);
            $entityManager->flush();
        }else{

            $follow = new Follow();
            $follow->setCreatedAt(new \DateTimeImmutable());
            $follow->setFollowingId($user);
            $follow->setFollowerId($currentUser);

            $entityManager->persist($follow);
            $entityManager->flush();
        }


        
        return $this->redirectToRoute('app_user_profile', ['id' => $id]);
    }

}