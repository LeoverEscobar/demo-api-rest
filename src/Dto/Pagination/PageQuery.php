<?php

declare(strict_types=1);

namespace App\Dto\Pagination;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Parámetros de paginación extraídos del query string.
 *
 * Se asocia automáticamente con `#[MapQueryString]` en los
 * controllers que listan recursos: Symfony lee `?page=N&size=M`,
 * los castea a `int`, aplica los `#[Assert\...]` y entrega el DTO
 * hidratado al método del controller.
 *
 * Si la validación falla se emite `422 validation_failed` (el valor
 * por defecto de `#[MapQueryString]` es `404`; lo sobreescribimos
 * con `validationFailedStatusCode: 422` en cada controller para
 * mantener consistente el contrato de errores).
 *
 * Defaults: `page=1`, `size=20`. Tope máximo de `size=100` para
 * proteger al backend de peticiones que intenten traer la tabla
 * completa.
 */
final class PageQuery
{
    public function __construct(
        #[Assert\Positive(message: 'La página debe ser un entero positivo')]
        public int $page = 1,

        #[Assert\Range(
            min: 1,
            max: 100,
            notInRangeMessage: 'El tamaño debe estar entre {{ min }} y {{ max }}',
        )]
        public int $size = 20,
    ) {
    }
}
