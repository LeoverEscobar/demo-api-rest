<?php

declare(strict_types=1);

namespace App\Dto\Book;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload de entrada para `PUT /api/v1/books/{id}`.
 *
 * **Reemplazo total**: la lista de `authorIds` sustituye a la que
 * tuviera el libro; los autores previos que no aparezcan en el nuevo
 * array quedan desasociados automáticamente (ver
 * {@see \App\Service\BookService::update()}).
 *
 * La forma es idéntica a {@see CreateBookRequest} pero se mantiene
 * como clase separada para permitir que update evolucione sin tocar
 * create (y viceversa). Ejemplo real de por qué se separan: mañana
 * podemos querer que Update permita dejar `title` vacío para "no
 * tocarlo" y Create siga exigiéndolo — con una sola clase no se
 * podría distinguir.
 */
final class UpdateBookRequest
{
    /**
     * @param list<int> $authorIds
     */
    public function __construct(
        #[Assert\NotBlank(message: 'El título es obligatorio')]
        #[Assert\Length(max: 200, maxMessage: 'El título no puede superar {{ limit }} caracteres')]
        public string $title = '',

        #[Assert\Length(max: 20, maxMessage: 'El ISBN no puede superar {{ limit }} caracteres')]
        public ?string $isbn = null,

        #[Assert\Range(min: 1450, max: 2100, notInRangeMessage: 'El año debe estar entre {{ min }} y {{ max }}')]
        public ?int $publicationYear = null,

        #[Assert\Length(max: 10000, maxMessage: 'La sinopsis no puede superar {{ limit }} caracteres')]
        public ?string $synopsis = null,

        #[Assert\NotBlank(message: 'Debe indicar al menos un autor')]
        #[Assert\Count(min: 1, minMessage: 'Debe indicar al menos un autor')]
        #[Assert\All([
            new Assert\Type('integer'),
            new Assert\Positive(message: 'Los ids de autor deben ser enteros positivos'),
        ])]
        public array $authorIds = [],
    ) {
    }
}
