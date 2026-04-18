<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Book\BookResponse;
use App\Dto\Book\CreateBookRequest;
use App\Dto\Book\UpdateBookRequest;
use App\Dto\Pagination\Page;
use App\Dto\Pagination\PageMeta;
use App\Dto\Pagination\PageQuery;
use App\Entity\Author;
use App\Entity\Book;
use App\Enum\ApiError;
use App\Exception\ApiException;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;

/**
 * Lógica de negocio del recurso `Book`.
 *
 * Análogo a {@see AuthorService}. Además de las operaciones CRUD
 * simples, administra la relación muchos-a-muchos con {@see Author}:
 * cada creación o actualización pasa por {@see self::resolveAuthors()}
 * para garantizar que todos los IDs enviados por el cliente
 * correspondan a autores existentes (y no borrados lógicamente).
 */
final class BookService
{
    public function __construct(
        private readonly BookRepository $books,
        private readonly AuthorRepository $authors,
    ) {
    }

    /**
     * @return Page<BookResponse>
     */
    public function paginate(PageQuery $query): Page
    {
        $slice = $this->books->paginateWithAuthors($query->page, $query->size);
        $data = array_map(
            static fn (Book $b): BookResponse => BookResponse::fromEntity($b),
            $slice['items'],
        );

        return new Page(
            $data,
            PageMeta::build($query->page, $query->size, $slice['total']),
        );
    }

    /**
     * @throws ApiException ({@see ApiError::ResourceNotFound}) si no existe.
     */
    public function get(int $id): BookResponse
    {
        return BookResponse::fromEntity($this->findOrFail($id));
    }

    /**
     * @throws ApiException cuando algún `authorId` no existe (emite
     *         {@see ApiError::ValidationFailed} con `context.missingAuthorIds`).
     */
    public function create(CreateBookRequest $request): BookResponse
    {
        $authors = $this->resolveAuthors($request->authorIds);

        $book = (new Book())
            ->setTitle($request->title)
            ->setIsbn($request->isbn)
            ->setPublicationYear($request->publicationYear)
            ->setSynopsis($request->synopsis);

        foreach ($authors as $author) {
            $book->addAuthor($author);
        }

        $this->books->save($book);

        return BookResponse::fromEntity($book);
    }

    /**
     * Reemplaza por completo los datos del libro y su lista de autores.
     *
     * @throws ApiException si el libro no existe o algún autor no existe.
     */
    public function update(int $id, UpdateBookRequest $request): BookResponse
    {
        $book = $this->findOrFail($id);
        $authors = $this->resolveAuthors($request->authorIds);

        $book
            ->setTitle($request->title)
            ->setIsbn($request->isbn)
            ->setPublicationYear($request->publicationYear)
            ->setSynopsis($request->synopsis)
            ->clearAuthors();

        foreach ($authors as $author) {
            $book->addAuthor($author);
        }

        $this->books->save($book);

        return BookResponse::fromEntity($book);
    }

    /**
     * Borrado **lógico** del libro.
     *
     * Las filas del pivote `book_author` permanecen intactas en la
     * base de datos — no es necesario limpiarlas porque el libro
     * deja de aparecer en listados y detalles por el filtro global.
     *
     * @throws ApiException ({@see ApiError::ResourceNotFound}) si el id no existe.
     */
    public function delete(int $id): void
    {
        $book = $this->findOrFail($id);
        $this->books->softDelete($book);
    }

    /**
     * @throws ApiException
     */
    private function findOrFail(int $id): Book
    {
        $book = $this->books->findOneWithAuthors($id);
        if ($book === null) {
            throw new ApiException(
                ApiError::ResourceNotFound,
                detail: "El libro con id $id no existe",
                context: ['entity' => 'book', 'id' => $id],
            );
        }

        return $book;
    }

    /**
     * Convierte una lista de `authorIds` en entidades {@see Author}.
     *
     * Valida en una sola query que todos los IDs existan; si falta
     * alguno, lanza {@see ApiError::ValidationFailed} con el detalle
     * de cuáles faltaron. Los IDs se deduplican antes de consultar
     * para evitar que el cliente "infle" la relación enviando el
     * mismo ID varias veces. El filtro `soft_deletable` asegura que
     * autores borrados lógicamente se reporten como "faltantes".
     *
     * @param list<int> $ids
     * @return list<Author>
     * @throws ApiException cuando al menos un ID no corresponde a un autor vivo.
     */
    private function resolveAuthors(array $ids): array
    {
        $uniqueIds = array_values(array_unique($ids));
        $authors = $this->authors->findByIds($uniqueIds);

        if (count($authors) !== count($uniqueIds)) {
            $foundIds = array_map(static fn (Author $a): int => (int) $a->getId(), $authors);
            $missing = array_values(array_diff($uniqueIds, $foundIds));
            throw new ApiException(
                ApiError::ValidationFailed,
                detail: 'Uno o más autores no existen',
                context: ['missingAuthorIds' => $missing],
            );
        }

        return $authors;
    }
}
