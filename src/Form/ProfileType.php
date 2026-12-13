<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank(message: "Le nom d'utilisateur est obligatoire."),
                    new Assert\Length(max: 255, maxMessage: "Le nom d'utilisateur ne doit pas dépasser {{ limit }} caractères."),
                ],
            ])
            ->add('email', EmailType::class, [
                'constraints' => [
                    new Assert\NotBlank(message: "L'adresse e-mail est obligatoire."),
                    new Assert\Email(message: "L'adresse e-mail n'est pas valide."),
                    new Assert\Length(max: 180, maxMessage: "L'adresse e-mail ne doit pas dépasser {{ limit }} caractères."),
                ],
            ])
            ->add('previousPassword', PasswordType::class, [
                'required' => false,
            ])
            ->add('newPassword', PasswordType::class, [
                'required' => false,
                'constraints' => [
                    new Assert\Length(
                        min: User::PASSWORD_MIN_LENGTH,
                        max: 4096,
                        minMessage: 'Le nouveau mot de passe doit contenir au moins {{ limit }} caractères.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'profile_update',
        ]);
    }

    // Pas de préfixe : les champs gardent leurs noms simples (username, email...)
    public function getBlockPrefix(): string
    {
        return '';
    }
}
