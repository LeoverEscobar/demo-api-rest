<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Enum\ApiError;
use App\Exception\ApiException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Convierte excepciones en respuestas JSON consistentes para el API.
 *
 * Listener sobre `kernel.exception` auto-registrado vía
 * `#[AsEventListener]`. Actúa únicamente bajo el prefijo `/api`; el
 * resto de la aplicación mantiene el manejo HTML por defecto de
 * Symfony.
 *
 * Formato de salida: RFC 7807 (`application/problem+json`) con dos
 * extensiones propias: `code` (identificador técnico) y `context`
 * (datos dinámicos asociados).
 *
 * Single source of truth: esta clase es el único lugar que construye
 * respuestas problem+json. Cualquier escenario nuevo de error debe
 * lanzar una {@see \App\Exception\ApiException}, no construir la
 * respuesta por su cuenta. Las excepciones propias de bundles
 * externos (p.ej. Lexik JWT) se traducen a `ApiException` en sus
 * respectivos subscribers antes de llegar aquí.
 */
#[AsEventListener]
final class ApiExceptionListener
{
    public function __construct(
        #[Autowire('%kernel.debug%')]
        private readonly bool $debug,
    ) {
    }

    /**
     * Ramas de mapeo (en orden de evaluación):
     *   1. `ApiException` → usa el caso del enum asociado.
     *   2. `ValidationFailedException` o `UnprocessableEntityHttpException`
     *      provenientes de `#[MapRequestPayload]` → serializa violaciones
     *      campo a campo en `context.errors`.
     *   3. `HttpExceptionInterface` genérico → `http_error` con el
     *      status original del throwable.
     *   4. Cualquier otra excepción → `InternalError` (500). En debug
     *      se expone clase/archivo/línea para diagnóstico.
     */
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $throwable = $event->getThrowable();

        if ($throwable instanceof ApiException) {
            $payload = $this->problem(
                $throwable->error->value,
                $throwable->error->title(),
                $throwable->error->status(),
                $throwable->detail,
                $throwable->context,
            );
        } elseif (null !== $validationErrors = $this->extractValidationErrors($throwable)) {
            $error = ApiError::ValidationFailed;
            $payload = $this->problem(
                $error->value,
                $error->title(),
                $error->status(),
                null,
                ['errors' => $validationErrors],
            );
        } elseif ($throwable instanceof HttpExceptionInterface) {
            $payload = $this->problem(
                'http_error',
                $throwable->getMessage() !== '' ? $throwable->getMessage() : 'Error HTTP',
                $throwable->getStatusCode(),
            );
        } else {
            $error = ApiError::InternalError;
            $payload = $this->problem(
                $error->value,
                $error->title(),
                $error->status(),
                $this->debug ? $throwable->getMessage() : null,
                $this->debug ? [
                    'exception' => $throwable::class,
                    'file' => $throwable->getFile(),
                    'line' => $throwable->getLine(),
                ] : [],
            );
        }

        $response = new JsonResponse($payload, $payload['status']);
        $response->headers->set('Content-Type', 'application/problem+json');
        $event->setResponse($response);
    }

    /**
     * Detecta violaciones de `symfony/validator` tanto si vienen
     * directamente (como `ValidationFailedException`) como si vienen
     * envueltas en cualquier `HttpException` (es el caso de
     * `MapRequestPayload` y `MapQueryString`, que las envuelven en
     * 422 / 404 respectivamente).
     *
     * @return list<array{field: string, message: string, code: ?string}>|null
     */
    private function extractValidationErrors(\Throwable $throwable): ?array
    {
        $violations = null;

        if ($throwable instanceof ValidationFailedException) {
            $violations = $throwable->getViolations();
        } elseif ($throwable instanceof HttpExceptionInterface) {
            $previous = $throwable->getPrevious();
            if ($previous instanceof ValidationFailedException) {
                $violations = $previous->getViolations();
            }
        }

        if ($violations === null) {
            return null;
        }

        $errors = [];
        foreach ($violations as $violation) {
            /** @var ConstraintViolationInterface $violation */
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
                'code' => $violation->getCode(),
            ];
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function problem(
        string $code,
        string $title,
        int $status,
        ?string $detail = null,
        array $context = [],
    ): array {
        $payload = [
            'type' => 'about:blank',
            'code' => $code,
            'title' => $title,
            'status' => $status,
        ];

        if ($detail !== null && $detail !== $title) {
            $payload['detail'] = $detail;
        }

        if ($context !== []) {
            $payload['context'] = $context;
        }

        return $payload;
    }
}
