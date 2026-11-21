<?php

namespace App\Controller;

use App\Repository\FilterRepository;
use App\Repository\FollowRepository;
use App\Repository\LikeRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Entity\Follow;
use App\Entity\User;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    public function index(UserRepository $userRepository,FollowRepository $followRepository, LikeRepository $likeRepository, FilterRepository $filterRepository): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException('Connectez-vous pour vous abonner à un utilisateur.');
        }

        $likes = $likeRepository->findBy(['user_id' => $currentUser]);
        $nblikes = count($likes);
        
        $filterOfUser = $filterRepository->findBy(['user_id' => $currentUser]);

        $nbFollowing = count($currentUser->getFollowing());
        $nbFollowers = count($currentUser->getFollowers());
    
        return $this->render('profile/index.html.twig', [
            'profileUser' => $currentUser,
            'nblikes' => $nblikes,
            'nbFollowers' => $nbFollowers,
            'nbFollowing' => $nbFollowing,
            'filters' => $filterOfUser,
            'isOwnProfile' => true,
        ]);
    }
}