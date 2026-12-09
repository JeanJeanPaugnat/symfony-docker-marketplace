<?php

namespace App\Controller;

use App\Repository\FilterRepository;
use App\Repository\FollowRepository;
use App\Repository\LikeRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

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
    public function updateProfile(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        ValidatorInterface $validator,
        Security $security,
    ): Response {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException();
        }

        $csrfToken = $request->request->get('_token');
        if (!is_string($csrfToken) || !$this->isCsrfTokenValid('profile_update', $csrfToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $username = trim($request->request->getString('username'));
        $email = trim($request->request->getString('email'));
        $previousPassword = $request->request->getString('previousPassword');
        $newPassword = $request->request->getString('newPassword');

        $error = $this->firstViolation($validator, $username, [
            new Assert\NotBlank(message: "Le nom d'utilisateur est obligatoire."),
            new Assert\Length(max: 255, maxMessage: "Le nom d'utilisateur ne doit pas dépasser {{ limit }} caractères."),
        ]) ?? $this->firstViolation($validator, $email, [
            new Assert\NotBlank(message: "L'adresse e-mail est obligatoire."),
            new Assert\Email(message: "L'adresse e-mail n'est pas valide."),
            new Assert\Length(max: 180, maxMessage: "L'adresse e-mail ne doit pas dépasser {{ limit }} caractères."),
        ]);
        if ($newPassword !== '') {
            $error ??= $this->firstViolation($validator, $newPassword, [
                new Assert\Length(
                    min: User::PASSWORD_MIN_LENGTH,
                    max: 4096,
                    minMessage: 'Le nouveau mot de passe doit contenir au moins {{ limit }} caractères.',
                ),
            ]);
        }
        if ($error !== null) {
            return $this->profileError($error);
        }

        $emailChanged = $email !== $currentUser->getEmail();
        $passwordChanged = $newPassword !== '';
        $hasPassword = $currentUser->getPassword() !== null;

        if ($emailChanged) {
            if (!$hasPassword) {
                return $this->profileError("Ton compte est lié à Google : définis d'abord un mot de passe pour pouvoir changer d'adresse e-mail.");
            }

            $existingUser = $userRepository->findOneBy(['email' => $email]);
            if ($existingUser !== null && $existingUser->getId() !== $currentUser->getId()) {
                return $this->profileError('Cette adresse e-mail est déjà utilisée.');
            }
        }

        // Changer d'e-mail ou de mot de passe exige le mot de passe actuel
        // (sauf pour un compte Google qui n'en a pas encore et en crée un)
        if (($emailChanged || $passwordChanged) && $hasPassword) {
            if ($previousPassword === '') {
                return $this->profileError('Saisis ton mot de passe actuel pour modifier ton e-mail ou ton mot de passe.');
            }
            if (!$userPasswordHasher->isPasswordValid($currentUser, $previousPassword)) {
                return $this->profileError('Le mot de passe actuel est incorrect.');
            }
        }

        if ($passwordChanged) {
            $currentUser->setPassword($userPasswordHasher->hashPassword($currentUser, $newPassword));
        }
        $currentUser->setUsername($username);
        $currentUser->setEmail($email);
        $entityManager->flush();

        // L'e-mail sert d'identifiant et le mot de passe est contrôlé à chaque requête :
        // sans nouvelle connexion, la session serait fermée à la requête suivante.
        if ($emailChanged || $passwordChanged) {
            $security->login($currentUser, 'form_login', 'main');
        }

        $this->addFlash('success', 'Profil mis à jour.');

        return $this->redirectToRoute('app_profile');
    }

    /**
     * @param list<Constraint> $constraints
     */
    private function firstViolation(ValidatorInterface $validator, string $value, array $constraints): ?string
    {
        $violations = $validator->validate($value, $constraints);

        return count($violations) > 0 ? (string) $violations->get(0)->getMessage() : null;
    }

    private function profileError(string $message): Response
    {
        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_edit_profile');
    }

}
