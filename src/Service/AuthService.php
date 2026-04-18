<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Auth\LoginRequest;
use App\Dto\Auth\LoginResponse;
use App\Enum\ApiError;
use App\Exception\ApiException;
use App\Repository\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Orquestación del flujo de autenticación.
 *
 * Aquí viven las reglas de negocio del login — resolver al usuario,
 * verificar la contraseña y emitir el token JWT — de modo que el
 * {@see \App\Controller\AuthController} permanezca como una capa
 * delgada que solo traduce entre HTTP y dominio.
 *
 * El patrón se traslada tal cual al resto de services del proyecto:
 * constructor con dependencias finales inmutables, método público
 * por caso de uso, excepciones del dominio propagadas al listener
 * global.
 */
final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly JWTTokenManagerInterface $jwt,
    ) {
    }

    /**
     * Valida credenciales y emite un JWT firmado.
     *
     * Ambos caminos de fallo (usuario inexistente y password incorrecto)
     * devuelven el mismo {@see ApiError::InvalidCredentials} para no
     * filtrar qué emails están registrados, un vector común de
     * enumeración de cuentas.
     *
     * @throws ApiException cuando las credenciales no son válidas.
     */
    public function login(LoginRequest $request): LoginResponse
    {
        $user = $this->users->findOneByEmail($request->email);
        if ($user === null) {
            throw new ApiException(ApiError::InvalidCredentials);
        }

        if (!$this->hasher->isPasswordValid($user, $request->password)) {
            throw new ApiException(ApiError::InvalidCredentials);
        }

        return new LoginResponse($this->jwt->create($user));
    }
}
