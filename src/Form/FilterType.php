<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Création d'un filtre, ou remplacement de ses fichiers seuls (with_details: false).
 * Le contenu du script est ensuite vérifié par FilterStorage / P5FilterValidator.
 */
class FilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['with_details']) {
            $builder
                ->add('title', TextType::class, [
                    'constraints' => [
                        new Assert\NotBlank(message: 'Le titre du filtre est obligatoire.'),
                        new Assert\Length(max: 255, maxMessage: 'Le titre ne doit pas dépasser {{ limit }} caractères.'),
                    ],
                ])
                ->add('description', TextareaType::class, [
                    'required' => false,
                    'constraints' => [
                        new Assert\Length(max: 5000, maxMessage: 'La description ne doit pas dépasser {{ limit }} caractères.'),
                    ],
                ]);
        }

        $builder
            ->add('filter_file', FileType::class, [
                'constraints' => [
                    new Assert\NotBlank(message: 'Le fichier du filtre est obligatoire.'),
                    new Assert\File(
                        maxSize: '1M',
                        // un .js est souvent détecté comme text/plain
                        extensions: ['js' => ['text/plain', 'text/javascript', 'application/javascript', 'application/x-javascript']],
                        extensionsMessage: 'Le fichier du filtre doit être un fichier .js.',
                    ),
                ],
            ])
            ->add('thumbnail_file', FileType::class, [
                'constraints' => [
                    new Assert\NotBlank(message: 'La miniature est obligatoire.'),
                    new Assert\File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'La miniature doit être une image JPG, PNG ou WEBP.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'with_details' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'create_filter',
        ]);
        $resolver->setAllowedTypes('with_details', 'bool');
    }

    // Pas de préfixe : les champs gardent leurs noms simples (title, filter_file...)
    public function getBlockPrefix(): string
    {
        return '';
    }
}
