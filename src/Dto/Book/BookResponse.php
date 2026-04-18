<?php

declare(strict_types=1);

namespace App\Dto\Book;

use App\Dto\Author\AuthorResponse;
use App\Entity\Book;

/**
 * Representación de {@see Book} que viaja al cliente.
 *
 * Incluye la lista de autores **ya proyectada a DTOs**, no las
 * entidades directamente: el consumidor nunca ve objetos Doctrine.
 * Este patrón (DTO de respuesta con DTOs embebidos) escala bien a
 * relaciones más profundas sin caer en ciclos ni en lazy-loading
 * escondido.
 */
final class BookResponse
{
    /**
     * @param list<AuthorResponse> $authors
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $isbn,
        public ?int $publicationYear,
        public ?string $synopsis,
        public array $authors,
    ) {
    }

    /**
     * Proyecta un {@see Book} hidratado a su DTO de salida.
     *
     * Para evitar N+1 al iterar `$book->getAuthors()` esta fábrica
     * espera que los autores hayan sido pre-cargados por el
     * repositorio (con `addSelect('a')`); si la colección viene sin
     * hidratar, Doctrine emite una query extra por libro al serializar.
     */
    public static function fromEntity(Book $book): self
    {
        $authors = [];
        foreach ($book->getAuthors() as $author) {
            $authors[] = AuthorResponse::fromEntity($author);
        }

        return new self(
            (int) $book->getId(),
            $book->getTitle(),
            $book->getIsbn(),
            $book->getPublicationYear(),
            $book->getSynopsis(),
            $authors,
        );
    }
}
