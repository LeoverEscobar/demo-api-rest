<?php

declare(strict_types=1);

namespace App\Entity\Concerns;

use Doctrine\ORM\Mapping as ORM;

/**
 * Comportamiento común para entidades con borrado lógico.
 *
 * Una entidad que use este trait gana una columna `deleted_at`
 * (nullable). El filtro global {@see \App\Doctrine\SoftDeletableFilter}
 * está activo por defecto en `config/packages/doctrine.yaml` y añade
 * automáticamente `WHERE deleted_at IS NULL` a toda consulta que
 * toque una entidad con este trait, incluyendo joins.
 *
 * Efecto práctico: cuando se invoca {@see self::markAsDeleted()} y se
 * flushea, la fila deja de aparecer en listados, detalles y relaciones
 * **sin tocar físicamente la base de datos**. Preservamos el histórico
 * gratis a cambio de que todas las queries pasen por el QueryBuilder
 * (una query `dbal:run-sql` cruda NO aplica el filtro).
 */
trait SoftDeletable
{
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): self
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    /**
     * Indica si la entidad está marcada como borrada.
     */
    public function isDeleted(): bool
    {
        return $this->deletedAt !== null;
    }

    /**
     * Marca la entidad como borrada con timestamp actual.
     *
     * No hace flush — el repositorio es el responsable de persistir
     * el cambio (ver {@see \App\Repository\BookRepository::softDelete()}).
     */
    public function markAsDeleted(): self
    {
        $this->deletedAt = new \DateTimeImmutable();

        return $this;
    }

    /**
     * Revierte el borrado lógico (restore).
     *
     * Útil para operaciones de administración; hoy no hay endpoint
     * que lo exponga.
     */
    public function restore(): self
    {
        $this->deletedAt = null;

        return $this;
    }
}
