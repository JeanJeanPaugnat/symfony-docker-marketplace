<?php

namespace App\Controller\Admin;

use App\Entity\Filter;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class FilterCrudController extends AbstractCrudController
{
    public function __construct(
        #[Autowire('%app.filter_upload_directory%')]
        private string $uploadDirectory,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Filter::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Filtre')
            ->setEntityLabelInPlural('Filtres')
            ->setSearchFields(['title', 'description', 'user_id.username'])
            ->setDefaultSort(['created_at' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            // Un filtre a besoin d'un fichier uploadé + vérifié : la création passe par le site, pas par l'admin
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('user_id', 'Auteur'))
            ->add('created_at')
            ->add('downloads_count');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('title', 'Titre');
        yield TextareaField::new('description')->hideOnIndex();
        yield AssociationField::new('user_id', 'Auteur');
        yield IntegerField::new('downloads_count', 'Téléchargements')->hideOnForm();
        yield DateTimeField::new('created_at', 'Créé le')->hideOnForm();
        yield TextField::new('filename', 'Fichier')->hideOnForm();
        yield TextField::new('thumbnail_filename', 'Miniature')->onlyOnDetail();
    }

    /**
     * Supprime aussi le fichier du filtre et sa miniature sur le disque,
     * comme le fait FilterController::delete.
     */
    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $filePath = $this->safePath($this->uploadDirectory, $entityInstance->getFilename());
        $thumbnailPath = $this->safePath($this->uploadDirectory . DIRECTORY_SEPARATOR . 'thumbnails', $entityInstance->getThumbnailFilename());

        parent::deleteEntity($entityManager, $entityInstance);

        $filesystem = new Filesystem();
        foreach ([$filePath, $thumbnailPath] as $path) {
            if ($path !== null) {
                $filesystem->remove($path);
            }
        }
    }

    private function safePath(string $directory, ?string $filename): ?string
    {
        if (!$filename || basename($filename) !== $filename || str_contains($filename, '\\')) {
            return null;
        }

        $directory = realpath($directory);
        if ($directory === false) {
            return null;
        }

        $path = realpath($directory . DIRECTORY_SEPARATOR . $filename);
        if ($path === false || !is_file($path) || !str_starts_with($path, $directory . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $path;
    }
}
