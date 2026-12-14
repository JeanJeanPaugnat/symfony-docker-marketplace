<?php

namespace App\Controller\Admin;

use App\Entity\Filter;
use App\Service\FilterStorage;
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

/** @extends AbstractCrudController<Filter> */
class FilterCrudController extends AbstractCrudController
{
    public function __construct(
        private FilterStorage $storage,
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
     * comme le fait FilterController::deleteFilter.
     */
    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $filePath = $this->storage->filterPath($entityInstance);
        $thumbnailPath = $this->storage->thumbnailPath($entityInstance);

        parent::deleteEntity($entityManager, $entityInstance);

        $this->storage->remove($filePath, $thumbnailPath);
    }
}
