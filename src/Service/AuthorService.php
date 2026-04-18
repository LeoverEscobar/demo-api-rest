<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Author\AuthorResponse;
use App\Dto\Author\CreateAuthorRequest;
use App\Dto\Author\UpdateAuthorRequest;
use App\Dto\Pagination\Page;
use App\Dto\Pagination\PageMeta;
use App\Dto\Pagination\PageQuery;
use App\Entity\Author;
use App\Enum\ApiError;
use App\Exception\ApiException;
use App\Repository\AuthorRepository;

/**
 * Lógica de negocio del recurso `Author`.
 *
 * Cada método corresponde a un caso de uso expuesto por el
 * {@see \App\Controller\AuthorController}. Las excepciones de dominio
 * son siempre {@see ApiException} para que el listener global las
 * traduzca uniformemente a `application/problem+json`.
 *
 * Responsabilidades claras:
 *   - Service: reglas de negocio + orquestación de repositorios.
 *   - Repository: acceso a datos (queries) + persistencia encapsulada.
 *   - DTOs: contrato de entrada y salida.
 *
 * Nota: el service no inyecta `EntityManagerInterface`. Toda la
 * persistencia pasa por los métodos `save()`, `softDelete()` del
 * repositorio. Este patrón se parece al `JpaRepository` de Spring
 * Data y mantiene el acoplamiento con Doctrine dentro de la capa de
 * acceso a datos.
 */
final class AuthorService
{
    public function __construct(
        private readonly AuthorRepository $authors,
    ) {
    }

    /**
     * Devuelve una página de autores ordenados alfabéticamente.
     *
     * @return Page<AuthorResponse>
     */
    public function paginate(PageQuery $query): Page
    {
        $slice = $this->authors->paginateOrdered($query->page, $query->size);
        $data = array_map(
            static fn (Author $a): AuthorResponse => AuthorResponse::fromEntity($a),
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
    public function get(int $id): AuthorResponse
    {
        return AuthorResponse::fromEntity($this->findOrFail($id));
    }

    public function create(CreateAuthorRequest $request): AuthorResponse
    {
        $author = (new Author())
            ->setFirstName($request->firstName)
            ->setLastName($request->lastName)
            ->setBiography($request->biography);

        $this->authors->save($author);

        return AuthorResponse::fromEntity($author);
    }

    /**
     * @throws ApiException ({@see ApiError::ResourceNotFound}) si el id no existe.
     */
    public function update(int $id, UpdateAuthorRequest $request): AuthorResponse
    {
        $author = $this->findOrFail($id);
        $author
            ->setFirstName($request->firstName)
            ->setLastName($request->lastName)
            ->setBiography($request->biography);

        $this->authors->save($author);

        return AuthorResponse::fromEntity($author);
    }

    /**
     * Borrado **lógico** del autor.
     *
     * Se marca `deleted_at = now()`; a partir de ahí el filtro global
     * `soft_deletable` lo excluye de todas las consultas. Los libros
     * que lo tenían asociado siguen existiendo — el JOIN con `authors`
     * simplemente deja de devolverlo en la colección hidratada.
     *
     * @throws ApiException ({@see ApiError::ResourceNotFound}) si el id no existe.
     */
    public function delete(int $id): void
    {
        $author = $this->findOrFail($id);
        $this->authors->softDelete($author);
    }

    /**
     * @throws ApiException
     */
    private function findOrFail(int $id): Author
    {
        $author = $this->authors->find($id);
        if ($author === null) {
            throw new ApiException(
                ApiError::ResourceNotFound,
                detail: "El autor con id $id no existe",
                context: ['entity' => 'author', 'id' => $id],
            );
        }

        return $author;
    }
}
