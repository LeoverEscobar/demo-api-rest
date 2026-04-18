<?php

declare(strict_types=1);

namespace App\Dto\Author;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload de entrada para `POST /api/v1/authors`.
 *
 * Los mensajes de los `Assert` están en español porque llegan tal
 * cual al consumidor de la API como `context.errors[].message`. Los
 * tamaños máximos replican exactamente los de la columna en
 * {@see \App\Entity\Author}, para que la validación falle con un
 * mensaje claro antes de que Doctrine intente insertar y reviente
 * con un error crudo de SQL.
 */
final class CreateAuthorRequest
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
