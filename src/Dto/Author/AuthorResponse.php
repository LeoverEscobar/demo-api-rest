<?php

declare(strict_types=1);

namespace App\Dto\Author;

use App\Entity\Author;

/**
 * Representación de {@see Author} que viaja al cliente.
 *
 * Separar respuesta y entidad cumple dos objetivos:
 *   1. **Control del contrato**: el JSON expuesto no depende de la
 *      forma interna de la entidad Doctrine. Si mañana se añade una
 *      columna `internalNotes`, el DTO decide si exponerla o no.
 *   2. **Cortar ciclos**: una entidad lado-inverso de M:N podría
 *      serializar infinitamente ({@see Author}→books→author→books...);
 *      el DTO los evita por construcción.
 *
 * La fábrica {@see self::fromEntity()} es el único camino para crear
 * un `AuthorResponse`: centraliza el mapeo y deja los constructores
 * del controller/servicio limpios.
 */
final class AuthorResponse
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public ?string $biography,
    ) {
    }

    /**
     * Proyecta una entidad {@see Author} persistida a su DTO de salida.
     *
     * Asume que la entidad ya tiene ID (es decir, ya fue persistida y
     * flusheada). Si la entidad es transitoria, `getId()` devolvería
     * `null` y el cast provocaría `TypeError`.
     */
    public static function fromEntity(Author $author): self
    {
        return new self(
            (int) $author->getId(),
            $author->getFirstName(),
            $author->getLastName(),
            $author->getBiography(),
        );
    }
}
