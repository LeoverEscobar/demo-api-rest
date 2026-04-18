<?php

declare(strict_types=1);

namespace App\Dto\Auth;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload de entrada para el endpoint `POST /api/v1/auth/login`.
 *
 * Se hidrata automáticamente desde el body JSON gracias al atributo
 * `#[MapRequestPayload]` del controller. Antes de que el método del
 * controller se ejecute, el componente de validación aplica los
 * `#[Assert\...]` declarados aquí; si falla, Symfony lanza una
 * excepción de validación que el listener global traduce a un
 * `application/problem+json` con código `validation_failed`.
 */
final class LoginRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'El correo es obligatorio')]
        #[Assert\Email(message: 'Debe ser un correo válido')]
        public string $email = '',

        #[Assert\NotBlank(message: 'La contraseña es obligatoria')]
        #[Assert\Length(min: 6, minMessage: 'La contraseña debe tener al menos {{ limit }} caracteres')]
        public string $password = '',
    ) {
    }
}
