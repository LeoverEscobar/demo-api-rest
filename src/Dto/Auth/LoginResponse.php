<?php

declare(strict_types=1);

namespace App\Dto\Auth;

/**
 * Respuesta del endpoint `POST /api/v1/auth/login`.
 *
 * El cliente (p.ej. el frontend Vue) debe guardar `token` y enviarlo
 * en cada petición posterior bajo el header
 * `Authorization: Bearer <token>`. `expiresIn` viene en segundos y
 * debe coincidir con `token_ttl` de `lexik_jwt_authentication.yaml`
 * (1 hora por defecto).
 */
final class LoginResponse
{
    public function __construct(
        public string $token,
        public string $tokenType = 'Bearer',
        public int $expiresIn = 3600,
    ) {
    }
}
