<?php

declare(strict_types=1);

namespace App\Dto\Author;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload de entrada para `PUT /api/v1/authors/{id}`.
 *
 * Semántica **PUT = reemplazo total**: todos los campos que admiten
 * valor (incluidos los nullables) se sobrescriben con lo que venga
 * en el payload. No hay PATCH parcial en esta versión; si el cliente
 * quiere mantener la biografía actual, debe reenviarla.
 *
 * El DTO es idéntico en forma a {@see CreateAuthorRequest} — se
 * mantienen como clases separadas a propósito para permitir que
 * create y update evolucionen de manera independiente (por ejemplo,
 * un campo `slug` que solo se setea al crear).
 */
final class UpdateAuthorRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'El nombre es obligatorio')]
        #[Assert\Length(max: 100, maxMessage: 'El nombre no puede superar {{ limit }} caracteres')]
        public string $firstName = '',

        #[Assert\NotBlank(message: 'El apellido es obligatorio')]
        #[Assert\Length(max: 100, maxMessage: 'El apellido no puede superar {{ limit }} caracteres')]
        public string $lastName = '',

        #[Assert\Length(max: 5000, maxMessage: 'La biografía no puede superar {{ limit }} caracteres')]
        public ?string $biography = null,
    ) {
    }
}
