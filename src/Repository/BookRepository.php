<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Acceso a datos de {@see Book}.
 *
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * Devuelve una página de libros con sus autores pre-cargados.
     *
     * Usa {@see Paginator} de Doctrine, que ejecuta tres queries
     * internamente: `COUNT(DISTINCT id)` para el total, un `SELECT`
     * de IDs de la página aplicando `LIMIT/OFFSET`, y el `SELECT`
     * final con el `JOIN` hidratado en memoria. Este desglose evita
     * el problema clásico de relaciones `to-many` donde
     * `COUNT(b) JOIN b.authors a` infla el total por la cardinalidad
     * del pivote (un libro con 3 autores se contaría 3 veces).
     *
     * El filtro global `soft_deletable` se aplica al libro y, por
     * cortesía, también al JOIN con autor: un autor borrado deja de
     * aparecer en la colección aunque el libro siga vivo.
     *
     * @param int $page Número de página 1-indexado.
     * @param int $size Tamaño de página.
     * @return array{items: list<Book>, total: int}
     */
    public function paginateWithAuthors(int $page, int $size): array
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->addSelect('a')
            ->orderBy('b.title', 'ASC')
            ->setFirstResult(($page - 1) * $size)
            ->setMaxResults($size);

        $paginator = new Paginator($qb);

        return [
            'items' => array_values(iterator_to_array($paginator)),
            'total' => count($paginator),
        ];
    }

    /**
     * Busca un libro por ID con sus autores pre-cargados.
     *
     * Devuelve `null` si no existe o si fue borrado lógicamente.
     */
    public function findOneWithAuthors(int $id): ?Book
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.authors', 'a')
            ->addSelect('a')
            ->where('b.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Persiste una entidad nueva o actualizada.
     */
    public function save(Book $book, bool $flush = true): void
    {
        $this->getEntityManager()->persist($book);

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
    public function softDelete(Book $book, bool $flush = true): void
    {
        $book->markAsDeleted();
        $this->save($book, $flush);
    }
}
