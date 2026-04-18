<?php

declare(strict_types=1);

namespace App\Dto\Pagination;

/**
 * Metadatos de una página de resultados.
 *
 * Se serializa como la propiedad `page` del envoltorio genérico
 * {@see Page}. El frontend usa estos valores para renderizar
 * paginadores y decidir si existen más páginas.
 *
 * `number` es **1-indexado** (la primera página es 1, no 0) — coherente
 * con lo que el usuario escribe en la URL y con lo que esperan las
 * UIs de paginación clásicas.
 */
final class PageMeta
{
    public function __construct(
        public int $number,
        public int $size,
        public int $totalItems,
        public int $totalPages,
    ) {
    }

    /**
     * Construye un `PageMeta` calculando `totalPages` a partir del total.
     *
     * Si `totalItems = 0`, `totalPages = 0` (convención: no hay
     * páginas en vez de "1 página vacía"). En cualquier otro caso
     * se redondea hacia arriba: con 5 items y `size=2`, `totalPages = 3`.
     *
     * @param int $page Página actual que se está devolviendo (1-indexada).
     * @param int $size Tamaño de página solicitado.
     * @param int $totalItems Cuenta total de registros en la fuente.
     */
    public static function build(int $page, int $size, int $totalItems): self
    {
        $totalPages = $totalItems === 0 ? 0 : (int) ceil($totalItems / $size);

        return new self($page, $size, $totalItems, $totalPages);
    }
}
