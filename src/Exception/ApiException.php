<?php

declare(strict_types=1);

namespace App\Exception;

use App\Enum\ApiError;

/**
 * Excepción única del dominio de la API.
 *
 * Todas las situaciones de error que deben propagarse al cliente se
 * lanzan con esta clase. El caso concreto se identifica por el enum
 * {@see ApiError}; el detalle y el contexto permiten adjuntar
 * información dinámica (ids faltantes, errores de validación, etc.).
 *
 * No tiene subclases: nuevos escenarios se agregan como casos del enum.
 * Esa regla es deliberada — facilita que los trainees aprendan el
 * mapeo error→HTTP en un solo lugar sin perseguir jerarquías.
 *
 * El listener global {@see \App\EventListener\ApiExceptionListener}
 * es el único consumidor conocido: captura la excepción en
 * `kernel.exception` y construye la respuesta problem+json.
 */
final class ApiException extends \RuntimeException
{
    /**
     * @param ApiError            $error    Caso del catálogo que describe la naturaleza del error.
     * @param string|null         $detail   Mensaje específico del contexto (opcional). Si es `null`
     *                                      se usa {@see ApiError::title()}.
     * @param array<string, mixed> $context Metadatos dinámicos que se exponen bajo `context` en el
     *                                      JSON de salida (ids, nombres de campo, etc.).
     * @param \Throwable|null      $previous Excepción previa, útil para trazabilidad en logs.
     */
    public function __construct(
        public readonly ApiError $error,
        public readonly ?string $detail = null,
        public readonly array $context = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($detail ?? $error->title(), $error->status(), $previous);
    }
}
