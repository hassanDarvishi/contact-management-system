<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\AuthController;
use App\Models\Admin;
use Override;
use PHPUnit\Framework\TestCase;

/**
 * تست قابلیت‌های کنترلر احراز هویت مدیران.
 */

class AuthControllerTest extends TestCase
{
    /**
     * آماده‌سازی محیط تست قبل از هر آزمون.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';

        http_response_code(200);
    }
    /**
     * پاک‌سازی محیط تست پس از هر آزمون.
     *
     * @return void
     */

    public function tearDown(): void
    {

        $_SESSION = [];
        $_POST = [];

        unset($_SERVER['REQUEST_METHOD']);

        http_response_code(200);

        parent::tearDown();
    }

    /**
     * ساخت کنترلر با مدل آزمایشی مدیران.
     *
     * @return AuthController کنترلر آماده تست
     */

    private function createController(): AuthController
    {
        $admin = $this->createStub(Admin::class);

        return new AuthController($admin);
    }

    /**
     * بررسی رد درخواست غیر POST برای ورود.
     *
     * @return void
     */
    public function testLoginRejectsNonPostRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $controller = $this->createController();
        
        $controller->login();

        $this->assertSame(405, http_response_code());
    }
    /**
     * بررسی رد درخواست دارای توکن CSRF نامعتبر.
     *
     * @return void
     */
    public function testLoginRejectsInvalidCsrfToken(): void
    {
        $_POST['_csrf_token'] = 'invalid-token';

        $controller = $this->createController();

        $controller->login();

        $this->assertSame(419, http_response_code());
    }
}
