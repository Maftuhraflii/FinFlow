<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (HttpResponseException $e, Request $request) {
            return $this->isApiRequest($request) ? $e->getResponse() : null;
        });

        $this->renderable(function (ValidationException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError(
                'Validasi gagal.',
                422,
                $e->errors()
            );
        });

        $this->renderable(function (AuthenticationException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError(
                'Tidak terautentikasi. Token tidak valid atau tidak tersedia.',
                401
            );
        });

        $this->renderable(function (AccessDeniedHttpException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError('Anda tidak memiliki akses ke data ini.', 403);
        });

        $this->renderable(function (NotFoundHttpException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError('Data atau endpoint tidak ditemukan.', 404);
        });

        $this->renderable(function (MethodNotAllowedHttpException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError('HTTP method tidak diizinkan untuk endpoint ini.', 405);
        });

        $this->renderable(function (ThrottleRequestsException $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            return $this->apiError('Terlalu banyak permintaan. Silakan coba lagi nanti.', 429);
        });

        $this->renderable(function (HttpExceptionInterface $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = HttpResponse::$statusTexts[$status] ?? 'Permintaan gagal.';

            return $this->apiError($message, $status);
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if (!$this->isApiRequest($request)) {
                return null;
            }

            // Jangan bocorkan stack trace, query, atau detail internal ke client API.
            return $this->apiError('Terjadi kesalahan pada server.', 500);
        });
    }

    private function isApiRequest(Request $request): bool
    {
        return $request->is('api/*');
    }

    private function apiError(string $message, int $status, ?array $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
