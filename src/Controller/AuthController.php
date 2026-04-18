<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Auth\LoginRequest;
use App\Dto\Auth\LoginResponse;
use App\Service\AuthService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Endpoint de autenticación de la API.
 *
 * Expone un único recurso: `POST /api/v1/auth/login`. La URL está
 * marcada como pública en `config/packages/security.yaml` (patrón
 * `^/api/v1/auth/login$` con `security: false`) para que se pueda
 * obtener un token sin ya tener uno.
 *
 * El controller en sí no hace nada más que traducir entre HTTP y
 * dominio — la lógica vive en {@see AuthService}.
 */
#[Route('/api/v1/auth')]
#[OA\Tag(name: 'Auth')]
final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
    ) {
    }

    /**
     * Autentica al usuario y devuelve un token JWT de 1 hora.
     *
     * `security: []` en la anotación OpenAPI sobrescribe el
     * requisito global de `bearerAuth` — sin él, Swagger UI pediría
     * un token incluso para el endpoint cuya misión es emitirlo.
     */
    #[Route('/login', methods: ['POST'])]
    #[OA\Post(
        summary: 'Autentica un usuario y devuelve un token JWT',
        security: [],
    )]
    #[OA\Response(
        response: 200,
        description: 'Autenticación exitosa',
        content: new Model(type: LoginResponse::class),
    )]
    #[OA\Response(response: 401, description: 'Credenciales inválidas')]
    #[OA\Response(response: 422, description: 'Validación fallida')]
    public function login(#[MapRequestPayload] LoginRequest $request): JsonResponse
    {
        $response = $this->auth->login($request);

        return new JsonResponse([
            'token' => $response->token,
            'tokenType' => $response->tokenType,
            'expiresIn' => $response->expiresIn,
        ]);
    }
}
