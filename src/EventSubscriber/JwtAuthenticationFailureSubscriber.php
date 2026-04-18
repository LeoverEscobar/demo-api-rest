<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Enum\ApiError;
use App\Exception\ApiException;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Traduce los eventos de fallo de Lexik a {@see ApiException}.
 *
 * Single source of truth: la construcción del payload
 * `application/problem+json` vive exclusivamente en
 * {@see \App\EventListener\ApiExceptionListener}. Este subscriber
 * actúa como un puente — recibe el evento nativo del bundle y
 * lanza la excepción de dominio equivalente; el listener global
 * la captura en `kernel.exception` y construye la respuesta.
 */
final class JwtAuthenticationFailureSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Events::JWT_NOT_FOUND => 'onNotFound',
            Events::JWT_INVALID => 'onInvalid',
            Events::JWT_EXPIRED => 'onExpired',
        ];
    }

    public function onNotFound(JWTNotFoundEvent $event): void
    {
        throw new ApiException(ApiError::AuthenticationRequired, previous: $event->getException());
    }

    public function onInvalid(JWTInvalidEvent $event): void
    {
        throw new ApiException(ApiError::AuthenticationRequired, previous: $event->getException());
    }

    public function onExpired(JWTExpiredEvent $event): void
    {
        throw new ApiException(ApiError::TokenExpired, previous: $event->getException());
    }
}
