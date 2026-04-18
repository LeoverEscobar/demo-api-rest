<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Acceso a datos de {@see User}.
 *
 * Extiende {@see ServiceEntityRepository} — el repo "por defecto" de
 * `doctrine/doctrine-bundle` — que nos regala `find()`, `findAll()`,
 * `findBy()`, `findOneBy()`, `count()` y `createQueryBuilder()` sin
 * escribir nada.
 *
 * Incluimos además métodos `save()`, `remove()` y `softDelete()` que
 * encapsulan el `EntityManager`. Así el service llama directamente al
 * repo para persistir (patrón familiar para quien viene de Spring
 * Data JPA) sin perder el control del flush.
 *
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Busca un usuario por su email (case-sensitive según collation de BD).
     *
     * Lo consume {@see \App\Service\AuthService::login()} para validar
     * credenciales. Devuelve `null` cuando no existe; el servicio lo
     * traduce a {@see \App\Enum\ApiError::InvalidCredentials} para no
     * filtrar qué emails están registrados.
     *
     * Gracias al filtro `soft_deletable` activo globalmente, los
     * usuarios borrados lógicamente no aparecen en el resultado.
     */
    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    /**
     * Persiste una entidad nueva o actualizada.
     *
     * @param bool $flush Si `false`, acumula el cambio en memoria sin
     *                    ejecutar SQL — útil para transacciones que
     *                    persisten varias entidades y flushean al final.
     */
    public function save(User $user, bool $flush = true): void
    {
        $this->getEntityManager()->persist($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Marca una entidad como borrada lógicamente (soft delete).
     *
     * Setea `deleted_at = now()` y flushea. El filtro global
     * `soft_deletable` se encarga de que la entidad deje de aparecer
     * en futuras consultas.
     *
     * Por política del proyecto **no se expone hard delete**: los
     * registros permanecen siempre en la base como histórico. Si en
     * un caso excepcional necesitas borrar físicamente (p.ej.
     * cumplimiento GDPR), hazlo con una query DDL directa en vez de
     * desde el código de aplicación.
     */
    public function softDelete(User $user, bool $flush = true): void
    {
        $user->markAsDeleted();
        $this->save($user, $flush);
    }
}
