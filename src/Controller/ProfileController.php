<?php

namespace App\Controller;

use App\Repository\FilterRepository;
use App\Repository\FollowRepository;
use App\Repository\LikeRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use App\Entity\Follow;
use App\Entity\User;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    public function index(UserRepository $userRepository, FollowRepository $followRepository, LikeRepository $likeRepository, FilterRepository $filterRepository): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException('Connectez-vous pour accéder à votre profil.');
        }

        $likes = $likeRepository->findBy(['user_id' => $currentUser]);
        $nblikes = count($likes);
        $filtersLiked = array_map(fn($like) => $like->getFilterId(), $likes);

        $filterOfUser = $filterRepository->findBy(['user_id' => $currentUser]);

        $nbFollowing = count($currentUser->getFollowing());
        $nbFollowers = count($currentUser->getFollowers());
    
        return $this->render('profile/index.html.twig', [
            'profileUser' => $currentUser,
            'nblikes' => $nblikes,
            'nbFollowers' => $nbFollowers,
            'nbFollowing' => $nbFollowing,
            'filters' => $filterOfUser,
            'filtersLiked' => $filtersLiked,
            'isOwnProfile' => true,
        ]);
    }

    #[Route('/profile/edit', name:'app_edit_profile', methods:'GET')]
    public function getModalEditProfile(): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException();
        }


        return $this->render('profile/modal.html.twig', [
            'user' => $currentUser,
        ]);
    }

    #[Route('/profile/edit', name:'app_profile_update', methods:'POST')]
    public function updateProfile(Request $request,UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException();
        }

        $username = trim($request->request->get('username'));
        $email = trim($request->request->get('email'));

        if (!is_string($username)) {
            $this->addFlash('error', "L'username est obligatoire.");
            return $this->redirectToRoute('app_edit_profile');
        }

        if (!is_string($email)) {
            $this->addFlash('error', "L'email est obligatoire.");
            return $this->redirectToRoute('app_edit_profile');
        }

        $existingUser = $userRepository->findOneBy(['email' => $email]);
        if ($existingUser !== null && $existingUser->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'Cette adresse e-mail est déjà utilisée.');
            return $this->redirectToRoute('app_edit_profile');
        }

        $previousPassword = $request->request->get('previousPassword');
        $newPassword = $request->request->get('newPassword');
        if($newPassword){
            if($previousPassword){
                $isValid = $userPasswordHasher->isPasswordValid($currentUser, $previousPassword);
                if($isValid){
                    $currentUser->setPassword($userPasswordHasher->hashPassword($currentUser, $newPassword));
                }else{
                    $this->addFlash('error', 'Le mot de passe est incorrect.');
                    return $this->redirectToRoute('app_edit_profile');
                }
            }
        }
        
        $currentUser->setUsername($username);
        $currentUser->setEmail($email);
        $entityManager->flush();

        return $this->redirectToRoute('app_profile');
    }

    // #[Route('/profile/likes', name:'app_likes_profile', methods:['GET'])]
    // public function getLikesUser(UserRepository $userRepository, LikeRepository $likeRepository): Response
    // {
    //     $currentUser = $this->getUser();
    //     if(!$currentUser instanceof User) {
    //         throw $this->createAccessDeniedException('Connectez-vous pour voir vos likes.');
    //     }

    //     $filtersLiked = $likeRepository->findBy(['user_id' => $currentUser]);


    //     return $this->redirectToRoute('app_profile', [
    //         'filtersLiked' => $filtersLiked,
    //     ]); 
    // }
}
