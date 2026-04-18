<?php

declare(strict_types=1);

namespace App\Dto\Pagination;

/**
 * Envoltorio genérico de una página de resultados.
 *
 * Única clase usada por todos los endpoints paginados — `data` lleva
 * el listado del tipo que devuelva cada recurso (p.ej.
 * `list<BookResponse>` o `list<AuthorResponse>`) y `page` los
 * metadatos.
 *
 * PHP no tiene genéricos en runtime, así que el tipo concreto del
 * array se declara de dos formas complementarias:
 *   1. PHPDoc `@template T` — para phpstan/psalm y para el IDE.
 *   2. `OA\JsonContent` inline en cada controller `list()` — para que
 *      Nelmio emita el `items: { $ref: ... }` correcto en el OpenAPI.
 *
 * @template T
 */
final class Page
{
    /**
     * @param list<T> $data
     */
    public function __construct(
        public array $data,
        public PageMeta $page,
    ) {
    }
}
