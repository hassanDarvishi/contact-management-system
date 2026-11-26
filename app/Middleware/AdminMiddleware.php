<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use App\Models\Admin;

/**
 * محافظت از مسیرهای پنل مدیریت.
 *
 * این کلاس وضعیت ورود مدیر را بررسی می‌کند
 * و از دسترسی کاربران غیرمجاز جلوگیری می‌کند.
 */

class AdminMiddleware
{
    /**
     * مدل مدیران برای بررسی اعتبار حساب.
     *
     * @var Admin
     */
    private Admin $admin;

    /**
     * ساخت Middleware.
     *
     * @param Admin $admin مدل مدیران
     * @return void
     */

    public function __construct(Admin $admin)
    {
        $this->admin = $admin;
    }

    /**
     * بررسی دسترسی مدیر به مسیر محافظت‌شده.
     *
     * @param callable $next عملیات بعدی در صورت مجاز بودن
     * @return void
     */

    public function handle(callable $next): void
    {
        $adminId = Session::get('admin_id');

        if (!is_int($adminId) || $adminId <= 0) {
            $this->denyAccess();
            return;
        }
        $admin = $this->admin->findById($adminId);

        if ($admin === null) {
            Session::remove('admin_id');
            Session::remove('admin_name');

            $this->denyAccess();
            return;
        }

        Session::set('admin_name', $admin['name']);

        $next();
    }

    /**
     * رد دسترسی و هدایت کاربر به صفحه ورود.
     *
     * @return void
     */

    private function denyAccess(): void
    {
        Session::flash(
            'error',
            'برای دسترسی به این بخش ابتدا وارد حساب مدیریت شوید.'
        );

        header('Location: /admin/login');
        exit;
    }
}
