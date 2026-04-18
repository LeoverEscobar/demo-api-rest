<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Author;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Acceso a datos de {@see Author}.
 *
 * Expone consultas específicas del dominio y los tres verbos de
 * persistencia estándar (`save`, `remove`, `softDelete`) para que el
 * servicio no dependa directamente del `EntityManager`.
 *
 * @extends ServiceEntityRepository<Author>
 */
class AuthorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Author::class);
    }

    /**
     * Devuelve una página de autores ordenados por apellido y nombre.
     *
     * Usa {@see Paginator} de Doctrine para resolver el total exacto
     * de registros y aplicar `LIMIT/OFFSET` sin necesidad de hacer
     * dos queries a mano.
     *
     * El filtro global `soft_deletable` se encarga de excluir los
     * registros borrados lógicamente tanto del total como del slice.
     *
     * @param int $page Número de página 1-indexado.
     * @param int $size Tamaño de página (cantidad máxima de items).
     * @return array{items: list<Author>, total: int}
     */
    public function paginateOrdered(int $page, int $size): array
    {
        $qb = $this->createQueryBuilder('a')
            ->orderBy('a.lastName', 'ASC')
            ->addOrderBy('a.firstName', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size);

        $paginator = new Paginator($qb);

        return [
            'items' => array_values(iterator_to_array($paginator)),
            'total' => count($paginator),
        ];
    }

    /**
     * Recupera múltiples autores por una lista de IDs en una sola query.
     *
     * Evita el patrón N+1 cuando hay que resolver varios autores a la
     * vez (por ejemplo al crear o actualizar un libro con varios
     * `authorIds`). Ante lista vacía devuelve `[]` sin tocar la BD.
     *
     * @param list<int> $ids
     * @return list<Author>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('a')
            ->where('a.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    /**
     * Persiste una entidad nueva o actualizada.
     */
    public function save(Author $author, bool $flush = true): void
    {
        $this->getEntityManager()->persist($author);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Marca una entidad como borrada lógicamente (soft delete).
     *
     * El proyecto no expone hard delete desde el código — ver
     * {@see UserRepository::softDelete()} para el rationale.
     */
    public function softDelete(Author $author, bool $flush = true): void
    {
        $author->markAsDeleted();
        $this->save($author, $flush);
    }
}
