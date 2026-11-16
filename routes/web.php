<?php

declare(strict_types=1);

use App\Controllers\ContactController;
use App\Validators\ContactValidator;
use App\Core\Router;
use App\Core\View;
use App\Core\Session;
use App\Core\Database;
use App\Models\Message;
use App\Services\MailService;





return function (Router $router): void {
    $mailConfig = require dirname(__DIR__) . '/config/mail.php';

    $mailService = new MailService($mailConfig);
    $contactController = new ContactController(
        new ContactValidator(),
        new Message(Database::getConnection()),
        $mailService
    );

    $router->get('/', [$contactController, 'index']);
    $router->get('/contact', [$contactController, 'index']);
    $router->post('/contact', [$contactController, 'store']);

    $router->get('/admin/dashboard', function (): void {

        View::render(
            'admin/dashboard',
            [
                'title' => 'داشبورد مدیریت',
                'adminName' => 'مدیر سیستم'
            ],
            'admin'
        );
    });

    // $router->get('/test-flash', function (): void {

    //     Session::flash(
    //         'success',
    //         'پیام آزمایشی با موفقیت نمایش داده شد!'
    //     );

    //     header('Location: /admin/dashboard');
    //     exit;
    // }); 
};
