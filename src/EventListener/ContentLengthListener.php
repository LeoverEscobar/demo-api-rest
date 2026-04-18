<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Añade el header `Content-Length` a toda respuesta bajo `/api/*`.
 *
 * **Por qué existe este listener:**
 * El servidor built-in de PHP (`php -S`) — muy usado en desarrollo —
 * omite el header `Content-Length` y cierra la conexión al terminar
 * (`Connection: close`), delegando en ese cierre la señal de fin de
 * body. Cuando hay un proxy intermedio (p.ej. el dev server de Vite
 * haciendo `proxy` a la API), el proxy mantiene una conexión
 * keep-alive hacia el navegador mientras lee del backend hasta EOF.
 * El navegador, al no recibir `Content-Length` ni `Transfer-Encoding:
 * chunked`, queda esperando más bytes y la request "se queda pegada"
 * hasta timeout.
 *
 * Calcular `Content-Length` explícitamente antes de emitir la
 * respuesta soluciona el problema de raíz, independiente del servidor.
 * Cuando migres a Nginx + PHP-FPM en producción este header se
 * generará igualmente, así que el listener no hace daño.
 *
 * Se salta respuestas de streaming (binarias o `StreamedResponse`)
 * porque en esos casos el tamaño no se conoce de antemano y debe
 * usarse `Transfer-Encoding: chunked`.
 *
 * Prioridad -1024 para correr al final, después de que cualquier otro
 * listener (p.ej. CORS, compresión) haya modificado el cuerpo.
 */
#[AsEventListener(event: KernelEvents::RESPONSE, priority: -1024)]
#[Autoconfigure(public: false)]
final class ContentLengthListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $response = $event->getResponse();

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return;
        }

        $headers = $response->headers;
        if ($headers->has('Content-Length') || $headers->has('Transfer-Encoding')) {
            return;
        }

        $content = $response->getContent();
        if ($content === false) {
            return;
        }

        $headers->set('Content-Length', (string) strlen($content));
    }
}
