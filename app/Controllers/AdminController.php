<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;

/**
 * مدیریت صفحات اصلی پنل مدیر.
 */

class AdminController
{

    /**
     * نمایش داشبورد مدیر.
     *
     * @return void
     */
    public function dashboard(): void
    {
        View::render('admin/dashboard', [
            'adminName' => Session::get('admin_name', 'مدیر'),
            'success' => Session::getflash('success')
        ], 'admin');
    }
}
