<?php

namespace App\Repository;

use App\Entity\Filter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Filter>
 */
class FilterRepository extends ServiceEntityRepository
{
    public const PER_PAGE = 12;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Filter::class);
    }

    /**
     * Filtres les plus récents, page par page, avec leur auteur chargé
     * dans la même requête (évite une requête par carte).
     *
     * @return WindowPage<Filter>
     */
    public function findLatestPaginated(int $page): WindowPage
    {
        $query = $this->createQueryBuilder('f')
            ->addSelect('u')
            ->innerJoin('f.user_id', 'u')
            ->orderBy('f.created_at', 'DESC')
            ->addOrderBy('f.id', 'DESC');

        return (new OffsetPaginator(fetchJoinCollection: false))
            ->paginate($query, Window::fromPageNumberAndSize(max(1, $page), self::PER_PAGE));
    }
}
