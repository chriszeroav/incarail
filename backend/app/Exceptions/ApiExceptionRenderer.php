<?php

namespace App\Exceptions;

use App\Exceptions\FootballData\FootballDataException;
use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class ApiExceptionRenderer
{
    private const NOT_FOUND_MESSAGES = [
        Team::class => 'El equipo no existe.',
        Player::class => 'El jugador no existe.',
        Competition::class => 'La competición no existe o aún no ha sido importada.',
        User::class => 'El usuario no existe.',
    ];

    private const FOOTBALL_DATA_CODES = [
        503 => 'football_data_unavailable',
        429 => 'football_data_rate_limited',
        404 => 'not_found',
        403 => 'football_data_forbidden',
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => $this->respond(
                422, 'validation_error', 'Los datos enviados no son válidos.', ['errors' => $e->errors()]
            ),
            $e instanceof AuthenticationException => $this->respond(
                401, 'unauthenticated', $this->messageOr($e->getMessage(), 'Unauthenticated.', 'Tu sesión no es válida o expiró. Inicia sesión nuevamente.')
            ),
            $e instanceof FootballDataException => $this->respond(
                $e->status(), self::FOOTBALL_DATA_CODES[$e->status()] ?? 'football_data_error', $e->getMessage(), headers: $e->headers()
            ),
            $e instanceof UnauthorizedException => $this->respond(
                403, 'forbidden', 'No tienes permiso para realizar esta acción.'
            ),
            $e instanceof AccessDeniedHttpException => $this->respond(
                403, 'forbidden', $this->messageOr($e->getMessage(), 'This action is unauthorized.', 'No tienes permiso para realizar esta acción.')
            ),
            $e instanceof NotFoundHttpException => $this->respond(
                404, 'not_found', $this->notFoundMessage($e)
            ),
            $e instanceof ThrottleRequestsException => $this->respond(
                429, 'too_many_requests', 'Demasiados intentos. Espera un momento e inténtalo de nuevo.', headers: $e->getHeaders()
            ),
            $e instanceof HttpExceptionInterface => $this->respond(
                $e->getStatusCode(), 'http_error', $e->getMessage() ?: 'No se pudo procesar la solicitud.', headers: $e->getHeaders()
            ),
            default => $this->respond(
                500, 'server_error', 'Ocurrió un error inesperado. Inténtalo más tarde.',
                config('app.debug') ? ['debug' => $e->getMessage()] : []
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    private function respond(int $status, string $code, string $message, array $extra = [], array $headers = []): JsonResponse
    {
        return response()->json(
            ['message' => $message, 'code' => $code, ...$extra],
            $status,
            $headers,
            JSON_UNESCAPED_UNICODE,
        );
    }

    private function messageOr(string $message, string $frameworkDefault, string $fallback): string
    {
        return $message === '' || $message === $frameworkDefault ? $fallback : $message;
    }

    private function notFoundMessage(NotFoundHttpException $e): string
    {
        $previous = $e->getPrevious();

        if ($previous instanceof ModelNotFoundException) {
            return self::NOT_FOUND_MESSAGES[$previous->getModel()] ?? 'El recurso solicitado no existe.';
        }

        return 'El recurso solicitado no existe.';
    }
}