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

use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Middleware\AdminMiddleware;
use App\Controllers\MessagesController;
use App\Models\Admin;

use App\Controllers\Api\ApiMessageController;
use App\Middleware\ApiAuthMiddleware;
use App\Models\ApiToken;
use App\Controllers\ApiTokenController;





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


    // Admin authentication
    $adminModel = new Admin(Database::getConnection());

    $authController = new AuthController($adminModel);
    $adminController = new AdminController();
    $adminMiddleware = new AdminMiddleware($adminModel);

    // API authentication and controllers

    $apiTokenModel = new ApiToken(Database::getConnection());

    $apiTokenController = new ApiTokenController($apiTokenModel);

    $apiAuthMiddleware = new ApiAuthMiddleware($apiTokenModel);

    $apiMessageController = new ApiMessageController(
        new Message(Database::getConnection())
    );

    $router->get('/admin/dashboard', function () use (
        $adminMiddleware,
        $adminController
    ): void {
        $adminMiddleware->handle(function () use ($adminController): void {
            $adminController->dashboard();
        });
    });
    // API Token Management
    $router->get('/admin/api-tokens', function () use (
        $adminMiddleware,
        $apiTokenController
    ): void {
        $adminMiddleware->handle(
            function () use ($apiTokenController): void {
                $apiTokenController->index();
            }
        );
    });

    $router->post('/admin/api-tokens/create', function () use (
        $adminMiddleware,
        $apiTokenController
    ): void {
        $adminMiddleware->handle(
            function () use ($apiTokenController): void {
                $apiTokenController->create();
            }
        );
    });

    $router->post('/admin/api-tokens/revoke', function () use (
        $adminMiddleware,
        $apiTokenController
    ): void {
        $adminMiddleware->handle(
            function () use ($apiTokenController): void {
                $apiTokenController->revoke();
            }
        );
    });
    $router->post('/admin/api-tokens/replace', function () use (
        $adminMiddleware,
        $apiTokenController
    ): void {
        $adminMiddleware->handle(
            function () use ($apiTokenController): void {
                $apiTokenController->replace();
            }
        );
    });
    $router->post('/admin/api-tokens/delete', function () use (
        $adminMiddleware,
        $apiTokenController
    ): void {
        $adminMiddleware->handle(
            function () use ($apiTokenController): void {
                $apiTokenController->delete();
            }
        );
    });
    $router->get('/admin/login', [$authController, 'index']);
    $router->post('/admin/login', [$authController, 'login']);
    $router->post('/admin/logout', [$authController, 'logout']);

    $router->get('/admin', function () use (
        $adminMiddleware,
        $adminController
    ): void {
        $adminMiddleware->handle(function () use ($adminController): void {
            $adminController->dashboard();
        });
    });

    $messageModel = new Message(Database::getConnection());

    $messagesController = new MessagesController(
        $messageModel,
        $mailService
    );

    $router->get('/admin/messages', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->index();
        });
    });

    $router->get('/admin/messages/show', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->show();
        });
    });


    $router->post('/admin/messages/status', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->updateStatus();
        });
    });
    $router->post('/admin/messages/reply', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->reply();
        });
    });

    $router->post('/admin/messages/retry-reply', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->retryReply();
        });
    });

    // Trash
    $router->get('/admin/messages/trash', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->trash();
        });
    });

    $router->post('/admin/messages/delete', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->delete();
        });
    });

    $router->post('/admin/messages/restore', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->restore();
        });
    });

    $router->post('/admin/messages/force-delete', function () use (
        $adminMiddleware,
        $messagesController
    ): void {
        $adminMiddleware->handle(function () use ($messagesController): void {
            $messagesController->forceDelete();
        });
    });

    // API routes

    $router->get('/api/messages', function () use (
        $apiAuthMiddleware,
        $apiMessageController
    ): void {
        $apiAuthMiddleware->handle(
            function (array $token) use ($apiMessageController): void {
                $apiMessageController->index();
            }
        );
    });
    $router->get('/api/messages/show', function () use (
        $apiAuthMiddleware,
        $apiMessageController
    ): void {
        $apiAuthMiddleware->handle(
            function (array $token) use ($apiMessageController): void {
                $apiMessageController->show();
            }
        );
    });

    $router->post('/api/messages/status', function () use (
        $apiAuthMiddleware,
        $apiMessageController
    ): void {
        $apiAuthMiddleware->handle(
            function (array $token) use ($apiMessageController): void {
                $apiMessageController->updateStatus();
            }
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
