<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Book\BookResponse;
use App\Dto\Book\CreateBookRequest;
use App\Dto\Book\UpdateBookRequest;
use App\Dto\Pagination\PageMeta;
use App\Dto\Pagination\PageQuery;
use App\Service\BookService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD HTTP del recurso `Book`.
 *
 * Mismo patrón que {@see AuthorController}: controller delgado que
 * delega en {@see BookService}. Los endpoints de POST y PUT aceptan
 * `authorIds` para enlazar el libro a autores existentes en la
 * relación M:N.
 */
#[Route('/api/v1/books')]
#[OA\Tag(name: 'Books')]
final class BookController
{
    public function __construct(
        private readonly BookService $books,
    ) {
    }

    /**
     * Lista paginada de libros con sus autores embebidos.
     *
     * Usa el envoltorio genérico {@see \App\Dto\Pagination\Page} —
     * la estructura exacta del `data[]` se declara inline en la
     * anotación OpenAPI para que Nelmio genere el schema correcto.
     */
    #[Route('', methods: ['GET'])]
    #[OA\Get(summary: 'Lista paginada de libros con sus autores embebidos')]
    #[OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1, minimum: 1))]
    #[OA\Parameter(name: 'size', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20, minimum: 1, maximum: 100))]
    #[OA\Response(
        response: 200,
        description: 'Página de libros',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: BookResponse::class)),
                ),
                new OA\Property(property: 'page', ref: new Model(type: PageMeta::class)),
            ],
        ),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 422, description: 'Parámetros de paginación inválidos')]
    public function list(
        #[MapQueryString(validationFailedStatusCode: 422)]
        PageQuery $query = new PageQuery(),
    ): JsonResponse {
        return new JsonResponse($this->books->paginate($query));
    }

    /**
     * Devuelve un libro por id con sus autores.
     */
    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(summary: 'Obtiene un libro por id')]
    #[OA\Response(
        response: 200,
        description: 'Libro encontrado',
        content: new Model(type: BookResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Libro no encontrado')]
    public function get(int $id): JsonResponse
    {
        return new JsonResponse($this->books->get($id));
    }

    /**
     * Crea un libro asociándolo a los autores especificados.
     *
     * El payload incluye `authorIds: int[]` con los ids ya existentes.
     * El service valida que todos los ids existan antes de persistir.
     */
    #[Route('', methods: ['POST'])]
    #[OA\Post(summary: 'Crea un nuevo libro y lo asocia a uno o más autores')]
    #[OA\Response(
        response: 201,
        description: 'Libro creado',
        content: new Model(type: BookResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 422, description: 'Validación fallida o autores inexistentes')]
    public function create(#[MapRequestPayload] CreateBookRequest $request): JsonResponse
    {
        return new JsonResponse($this->books->create($request), Response::HTTP_CREATED);
    }

    /**
     * Reemplaza los datos del libro y su lista de autores.
     *
     * `authorIds` es reemplazo total: lo que no venga en el nuevo
     * array se desasocia del libro.
     */
    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[OA\Put(summary: 'Actualiza un libro existente (reemplaza sus autores)')]
    #[OA\Response(
        response: 200,
        description: 'Libro actualizado',
        content: new Model(type: BookResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Libro no encontrado')]
    #[OA\Response(response: 422, description: 'Validación fallida o autores inexistentes')]
    public function update(int $id, #[MapRequestPayload] UpdateBookRequest $request): JsonResponse
    {
        return new JsonResponse($this->books->update($id, $request));
    }

    /**
     * Elimina un libro. Las filas del pivote se borran en cascada.
     */
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(summary: 'Elimina un libro')]
    #[OA\Response(response: 204, description: 'Libro eliminado')]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Libro no encontrado')]
    public function delete(int $id): JsonResponse
    {
        $this->books->delete($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
