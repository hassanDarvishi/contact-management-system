<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Models\Admin;

/**
 * مدیریت احراز هویت مدیران سیستم.
 *
 * این کلاس مسئول نمایش فرم ورود، بررسی اطلاعات ورود
 * و خروج امن مدیر از سیستم است.
 */
class AuthController
{
    /**
     * مدل دسترسی به اطلاعات مدیران.
     *
     * @var Admin
     */
    private Admin $admin;

    /**
     * حداکثر تعداد تلاش ناموفق ورود.
     *
     * @var int
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * مدت زمان محدودیت ورود بر حسب ثانیه.
     *
     * @var int
     */
    private const LOCK_TIME = 900;

    /**
     * ساخت کنترلر احراز هویت.
     *
     * @param Admin $admin مدل مدیران
     * @return void
     */
    public function __construct(Admin $admin)
    {
        $this->admin = $admin;
    }

    /**
     * نمایش صفحه ورود مدیر.
     *
     * @return void
     */
    public function index(): void
    {
        if (Session::get('admin_id') !== null) {
            header('Location: /admin');
            exit;
        }

        View::render('auth/login', [
            'csrfToken' => Csrf::token(),
            'error' => Session::getFlash('error'),
        ]);
    }

    /**
     * بررسی اطلاعات ارسالی و ورود مدیر.
     *
     * @return void
     */
    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            http_response_code(419);
            return;
        }

        $attempts = Session::get('admin_login_attempts', [
            'count' => 0,
            'locked_until' => 0,
        ]);

        if (!is_array($attempts)) {
            $attempts = [
                'count' => 0,
                'locked_until' => 0,
            ];
        }

        $lockedUntil = (int) ($attempts['locked_until'] ?? 0);

        if ($lockedUntil > time()) {
            http_response_code(429);
            Session::flash(
                'error',
                'تعداد تلاش‌های ورود بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.'
            );

            header('Location: /admin/login');
            exit;
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            !is_string($email)
            || !is_string($password)
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $password === ''
        ) {
            $this->recordFailedAttempt($attempts);

            Session::flash(
                'error',
                'ایمیل یا رمز عبور اشتباه است.'
            );

            header('Location: /admin/login');
            exit;
        }

        $admin = $this->admin->findByEmail($email);

        if (
            $admin === null
            || !password_verify($password, $admin['password'])
        ) {
            $this->recordFailedAttempt($attempts);

            Session::flash(
                'error',
                'ایمیل یا رمز عبور اشتباه است.'
            );

            header('Location: /admin/login');
            exit;
        }

        session_regenerate_id(true);

        Session::set('admin_id', (int) $admin['id']);
        Session::set('admin_name', $admin['name']);

        Session::remove('admin_login_attempts');

        Csrf::regenerate();

        header('Location: /admin');
        exit;
    }

    /**
     * ثبت تلاش ناموفق ورود و اعمال محدودیت در صورت نیاز.
     *
     * @param array<string, mixed> $attempts اطلاعات تلاش‌های قبلی
     * @return void
     */
    private function recordFailedAttempt(array $attempts): void
    {
        $count = (int) ($attempts['count'] ?? 0);
        $count++;

        $lockedUntil = 0;

        if ($count >= self::MAX_ATTEMPTS) {
            $lockedUntil = time() + self::LOCK_TIME;
            $count = 0;
        }

        Session::set('admin_login_attempts', [
            'count' => $count,
            'locked_until' => $lockedUntil,
        ]);
    }

    /**
     * خروج امن مدیر از سیستم.
     *
     * @return void
     */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            return;
        }

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            http_response_code(419);
            return;
        }

        Session::remove('admin_id');
        Session::remove('admin_name');
        Session::remove('admin_login_attempts');

        session_regenerate_id(true);

        Csrf::regenerate();

        Session::flash('success', 'با موفقیت از حساب خود خارج شدید.');

        header('Location: /admin/login');
        exit;
    }
}
