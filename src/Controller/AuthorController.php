<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Author\AuthorResponse;
use App\Dto\Author\CreateAuthorRequest;
use App\Dto\Author\UpdateAuthorRequest;
use App\Dto\Pagination\PageMeta;
use App\Dto\Pagination\PageQuery;
use App\Service\AuthorService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD HTTP del recurso `Author`.
 *
 * Controller delgado: cada método es idealmente una línea que delega
 * al service. Toda la validación la hacen los atributos
 * `#[MapQueryString]` y `#[MapRequestPayload]` antes de que el cuerpo
 * del método llegue a ejecutarse — si el payload es inválido, Symfony
 * lanza `ValidationFailedException` que el listener global traduce a
 * `422 validation_failed`.
 *
 * Las anotaciones `#[OA\...]` describen el contrato OpenAPI que
 * Nelmio vuelca en `docs/openapi.json`. Los `#[OA\Response]` con
 * `content: Model(...)` referencian los DTOs de salida para que el
 * cliente genere los tipos correctos.
 */
#[Route('/api/v1/authors')]
#[OA\Tag(name: 'Authors')]
final class AuthorController
{
    public function __construct(
        private readonly AuthorService $authors,
    ) {
    }

    /**
     * Lista paginada de autores.
     *
     * `?page` y `?size` son opcionales; los defaults se materializan
     * con `PageQuery` = new `PageQuery()` en la firma. El
     * `validationFailedStatusCode: 422` sobreescribe el default (404)
     * de `MapQueryString` para mantener consistente el contrato de
     * errores: los parámetros inválidos siempre devuelven 422.
     */
    #[Route('', methods: ['GET'])]
    #[OA\Get(summary: 'Lista paginada de autores ordenada por apellido')]
    #[OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 1, minimum: 1))]
    #[OA\Parameter(name: 'size', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 20, minimum: 1, maximum: 100))]
    #[OA\Response(
        response: 200,
        description: 'Página de autores',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'data',
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: AuthorResponse::class)),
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
        return new JsonResponse($this->authors->paginate($query));
    }

    /**
     * Devuelve un autor por id.
     *
     * El `requirements: ['id' => '\d+']` filtra en el router: un
     * request como `/api/v1/authors/abc` devuelve 404 del router
     * sin siquiera entrar al controller.
     */
    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[OA\Get(summary: 'Obtiene un autor por id')]
    #[OA\Response(
        response: 200,
        description: 'Autor encontrado',
        content: new Model(type: AuthorResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Autor no encontrado')]
    public function get(int $id): JsonResponse
    {
        return new JsonResponse($this->authors->get($id));
    }

    /**
     * Crea un autor. Devuelve 201 con la representación recién creada.
     */
    #[Route('', methods: ['POST'])]
    #[OA\Post(summary: 'Crea un nuevo autor')]
    #[OA\Response(
        response: 201,
        description: 'Autor creado',
        content: new Model(type: AuthorResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 422, description: 'Validación fallida')]
    public function create(#[MapRequestPayload] CreateAuthorRequest $request): JsonResponse
    {
        return new JsonResponse($this->authors->create($request), Response::HTTP_CREATED);
    }

    /**
     * Reemplaza los datos de un autor existente (PUT = reemplazo total).
     */
    #[Route('/{id}', methods: ['PUT'], requirements: ['id' => '\d+'])]
    #[OA\Put(summary: 'Actualiza un autor existente')]
    #[OA\Response(
        response: 200,
        description: 'Autor actualizado',
        content: new Model(type: AuthorResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Autor no encontrado')]
    #[OA\Response(response: 422, description: 'Validación fallida')]
    public function update(int $id, #[MapRequestPayload] UpdateAuthorRequest $request): JsonResponse
    {
        return new JsonResponse($this->authors->update($id, $request));
    }

    /**
     * Elimina un autor. Devuelve 204 sin body.
     */
    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(summary: 'Elimina un autor')]
    #[OA\Response(response: 204, description: 'Autor eliminado')]
    #[OA\Response(response: 401, description: 'Autenticación requerida')]
    #[OA\Response(response: 404, description: 'Autor no encontrado')]
    public function delete(int $id): JsonResponse
    {
        $this->authors->delete($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
