<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Models\ApiToken;

class ApiAuthMiddleware
{
    private ApiToken $apiToken;

    /**
     * ایجاد نمونه Middleware.
     *
     * @param ApiToken $apiToken
     */
    public function __construct(ApiToken $apiToken)
    {
        $this->apiToken = $apiToken;
    }

    /**
     * بررسی اعتبار توکن درخواست API.
     *
     * @param callable $next
     *
     * @return void
     */
    public function handle(callable $next): void
    {
        $authorization = $this->getAuthorizationHeader();

        if (
            $authorization === null
            || !preg_match(
                '/^Bearer\s+([a-f0-9]{64})$/i',
                trim($authorization),
                $matches
            )
        ) {
            $this->denyAccess();
            return;
        }

        $plainToken = $matches[1];

        $token = $this->apiToken->findValidToken($plainToken);

        if ($token === null) {
            $this->denyAccess();
            return;
        }

        if (!$this->apiToken->updateLastUsedAt(
            (int) $token['token_id']
        )) {
            $this->denyAccess();
            return;
        }

        $next($token);
    }

    /**
     * دریافت هدر Authorization.
     *
     * @return string|null
     */
    private function getAuthorizationHeader(): ?string
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();

            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    return is_string($value) ? $value : null;
                }
            }
        }

        $authorization = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        return is_string($authorization)
            ? $authorization
            : null;
    }

    /**
     * رد دسترسی و ارسال پاسخ JSON.
     *
     * @return void
     */
    private function denyAccess(): void
    {
        http_response_code(401);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => 'توکن دسترسی معتبر نیست یا ارسال نشده است.',
        ], JSON_UNESCAPED_UNICODE);
    }
}
