<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Filtro global que oculta entidades soft-deleted en todas las queries.
 *
 * Doctrine invoca {@see self::addFilterConstraint()} por cada entidad
 * que participa en una query (SELECT principal o JOIN). Si la entidad
 * declara el campo `deletedAt` (vía el trait
 * {@see \App\Entity\Concerns\SoftDeletable}), inyectamos la cláusula
 * `WHERE <alias>.deleted_at IS NULL`. Para entidades que no usan el
 * trait, devolvemos cadena vacía y el filtro no las afecta.
 *
 * Activado por defecto en `config/packages/doctrine.yaml`. Para
 * desactivarlo puntualmente (por ejemplo para recuperar registros
 * borrados desde un comando de administración):
 *
 * ```php
 * $em->getFilters()->disable('soft_deletable');
 * // ... query que incluye borrados
 * $em->getFilters()->enable('soft_deletable');
 * ```
 */
final class SoftDeletableFilter extends SQLFilter
{
    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->hasField('deletedAt')) {
            return '';
        }

        $columnName = $targetEntity->getColumnName('deletedAt');
        $platform = $this->getConnection()->getDatabasePlatform();
        $quotedColumn = $platform->quoteIdentifier($columnName);

        return sprintf('%s.%s IS NULL', $targetTableAlias, $quotedColumn);
    }
}
