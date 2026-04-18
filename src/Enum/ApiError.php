<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Catálogo canónico de errores expuestos por la API.
 *
 * Cada caso encapsula tres cosas:
 *   - Un identificador técnico (`value`) estable que el frontend usa
 *     para distinguir tipos de error sin parsear mensajes.
 *   - Un código HTTP correspondiente.
 *   - Un título legible en español para el usuario final.
 *
 * **Regla del proyecto**: nunca se crean subclases de
 * {@see \App\Exception\ApiException}; para un escenario nuevo se
 * agrega un caso aquí. Esto mantiene el catálogo en un solo lugar y
 * obliga a pensar el contrato antes de lanzar la excepción.
 */
enum ApiError: string
{
    case AuthenticationRequired = 'authentication_required';
    case InvalidCredentials = 'invalid_credentials';
    case TokenExpired = 'token_expired';
    case AccessDenied = 'access_denied';
    case ResourceNotFound = 'resource_not_found';
    case ResourceConflict = 'resource_conflict';
    case PayloadInvalid = 'payload_invalid';
    case ValidationFailed = 'validation_failed';
    case BusinessRuleViolation = 'business_rule_violation';
    case InternalError = 'internal_error';

    /**
     * Código HTTP asociado al caso.
     *
     * El listener lo usa para construir la `JsonResponse` final.
     */
    public function status(): int
    {
        return match ($this) {
            self::AuthenticationRequired,
            self::InvalidCredentials,
            self::TokenExpired => 401,
            self::AccessDenied => 403,
            self::ResourceNotFound => 404,
            self::ResourceConflict => 409,
            self::PayloadInvalid => 400,
            self::ValidationFailed,
            self::BusinessRuleViolation => 422,
            self::InternalError => 500,
        };
    }

    /**
     * Título en español mostrado al usuario final.
     *
     * Se usa como `title` del payload problem+json. Puede ser
     * sustituido por un `detail` más específico en el sitio donde
     * se lanza la excepción.
     */
    public function title(): string
    {
        return match ($this) {
            self::AuthenticationRequired => 'Se requiere autenticación',
            self::InvalidCredentials => 'Credenciales inválidas',
            self::TokenExpired => 'La sesión ha expirado',
            self::AccessDenied => 'Acceso denegado',
            self::ResourceNotFound => 'Recurso no encontrado',
            self::ResourceConflict => 'El recurso entra en conflicto con uno existente',
            self::PayloadInvalid => 'Solicitud mal formada',
            self::ValidationFailed => 'Validación fallida',
            self::BusinessRuleViolation => 'Regla de negocio incumplida',
            self::InternalError => 'Error interno del servidor',
        };
    }
}
