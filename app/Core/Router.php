<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $uri, callable $action): void
    {
        $this->routes['GET'][$uri] = $action;
    }

    public function post(string $uri, callable $action): void
    {
        $this->routes['POST'][$uri] = $action;
    }

    /**
     * اجرای Route متناسب با آدرس و متد درخواست.
     *
     * @param string $uri آدرس درخواست
     * @param string $method متد HTTP
     * @return void
     */
    public function dispatch(string $uri, string $method): void
    {
        $method = strtoupper($method);

        // حذف اسلش انتهایی از آدرس، به‌جز مسیر اصلی
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        $action = $this->routes[$method][$uri] ?? null;

        if ($action === null) {
            http_response_code(404);
            echo 'صفحه مورد نظر یافت نشد!';
            return;
        }

        call_user_func($action);
    }

    /**
     * اجرای Route متناسب با آدرس و متد درخواست.
     *
     * @param string $uri آدرس درخواست
     * @param string $method متد HTTP
     * @return void
     */
    // public function dispatch(string $uri, string $method): void
    // {
    //     $method = strtoupper($method);

    //     echo '<pre>';
    //     var_dump($uri);
    //     var_dump($method);
    //     var_dump(array_keys($this->routes['GET'] ?? []));
    //     echo '</pre>';

    //     $action = $this->routes[$method][$uri] ?? null;

    //     if ($action === null) {
    //         http_response_code(404);
    //         echo 'صفحه مورد نظر یافت نشد!';
    //         return;
    //     }

    //     call_user_func($action);
    // }
}
