<?php

declare(strict_types=1);

namespace App\Dto\Book;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload de entrada para `POST /api/v1/books`.
 *
 * `authorIds` hace explícita la relación M:N: el cliente envía
 * identificadores de autores ya existentes. La validación asegura
 * que se envíe al menos uno y que todos sean enteros positivos;
 * que los IDs apunten realmente a registros existentes se verifica
 * después en {@see \App\Service\BookService::create()}, donde se
 * lanza un `ApiException` con `context.missingAuthorIds` si alguno
 * no existe.
 *
 * El PHPDoc `@param list<int> $authorIds` es **obligatorio** para
 * que Nelmio emita `items: { type: integer }` limpio en el OpenAPI
 * — sin él, PHP considera el array polimórfico y Nelmio escribe un
 * `oneOf: [array, object]` que rompe la generación de clientes
 * TypeScript.
 */
final class CreateBookRequest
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
