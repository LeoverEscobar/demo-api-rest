<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Company>
 */
class CompanyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Company::class);
    }

    public function paginateOrdered(int $page, int $size): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.name', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size);

        $paginator = new Paginator($qb);

        return [
            'items' => array_values(iterator_to_array($paginator)),
            'total' => count($paginator),
        ];
    }

    public function findOneByNit(string $nit): ?Company
    {
        return $this->findOneBy(['nit' => $nit]);
    }

    public function save(Company $company, bool $flush = true): void
    {
        $this->getEntityManager()->persist($company);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function softDelete(Company $company, bool $flush = true): void
    {
        $company->markAsDeleted();
        $this->save($company, $flush);
    }
}