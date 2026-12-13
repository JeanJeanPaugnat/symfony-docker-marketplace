<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfileType;
use App\Repository\UserRepository;
use App\Service\ProfileViewBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    public function index(ProfileViewBuilder $profileViewBuilder): Response
    {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException('Connectez-vous pour accéder à votre profil.');
        }

        return $this->render('profile/index.html.twig', $profileViewBuilder->build($currentUser, $currentUser));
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
        Security $security,
    ): Response {
        $currentUser = $this->getUser();
        if(!$currentUser instanceof User){
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ProfileType::class);
        $form->handleRequest($request);
        if (!$form->isSubmitted()) {
            return $this->profileError('Formulaire manquant.');
        }
        if (!$form->isValid()) {
            return $this->profileError($form->getErrors(true)->current()->getMessage());
        }

        $username = (string) $form->get('username')->getData();
        $email = (string) $form->get('email')->getData();
        $previousPassword = (string) $form->get('previousPassword')->getData();
        $newPassword = (string) $form->get('newPassword')->getData();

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

    private function profileError(string $message): Response
    {
        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_edit_profile');
    }

}
