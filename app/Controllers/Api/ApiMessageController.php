<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Message;
use PDOException;

/**
 * مدیریت درخواست‌های API مربوط به پیام‌ها.
 */
class ApiMessageController
{
    private Message $message;

    /**
     * ایجاد نمونه کنترلر.
     *
     * @param Message $message
     */
    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    /**
     * دریافت فهرست پیام‌ها به همراه فیلتر و صفحه‌بندی.
     *
     * @return void
     *
     * @throws PDOException
     */
    public function index(): void
    {
        $page = filter_var(
            $_GET['page'] ?? '1',
            FILTER_VALIDATE_INT
        );

        $perPage = filter_var(
            $_GET['per_page'] ?? '10',
            FILTER_VALIDATE_INT
        );

        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? 'all';

        $errors = [];

        if ($page === false || $page < 1) {
            $errors['page'] = 'شماره صفحه معتبر نیست.';
        }

        if (
            $perPage === false ||
            $perPage < 1 ||
            $perPage > 100
        ) {
            $errors['per_page'] = 'تعداد پیام در هر صفحه باید بین ۱ تا ۱۰۰ باشد.';
        }

        if (!is_string($search)) {
            $errors['search'] = 'عبارت جست‌وجو معتبر نیست.';
        }

        if (!is_string($status) || !in_array(
            $status,
            ['all', 'unread', 'read', 'replied'],
            true
        )) {
            $errors['status'] = 'فیلتر وضعیت پیام معتبر نیست.';
        }

        if ($errors !== []) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'اطلاعات درخواست معتبر نیست.',
                'errors' => $errors,
            ]);

            return;
        }

        $search = trim($search);

        if (mb_strlen($search) > 255) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'عبارت جست‌وجو نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ]);

            return;
        }

        try {
            $total = $this->message->countMessages(
                $search,
                $status
            );

            $messages = $this->message->paginate(
                $page,
                $perPage,
                $search,
                $status
            );

            $this->jsonResponse(200, [
                'success' => true,
                'message' => 'فهرست پیام‌ها با موفقیت دریافت شد.',
                'data' => $messages,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => max(
                        1,
                        (int) ceil($total / $perPage)
                    ),
                ],
            ]);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            $this->jsonResponse(500, [
                'success' => false,
                'message' => 'خطایی هنگام دریافت پیام‌ها رخ داده است.',
            ]);
        }
    }

    /**
     * دریافت جزئیات یک پیام.
     *
     * @return void
     *
     * @throws PDOException
     */
    public function show(): void
    {
        $id = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id < 1) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'شناسه پیام معتبر نیست.',
            ]);

            return;
        }

        try {
            $message = $this->message->findById($id);

            if ($message === null) {
                $this->jsonResponse(404, [
                    'success' => false,
                    'message' => 'پیام موردنظر پیدا نشد.',
                ]);

                return;
            }

            $this->jsonResponse(200, [
                'success' => true,
                'message' => 'اطلاعات پیام با موفقیت دریافت شد.',
                'data' => $message,
            ]);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            $this->jsonResponse(500, [
                'success' => false,
                'message' => 'خطایی هنگام دریافت اطلاعات پیام رخ داده است.',
            ]);
        }
    }

    /**
     * تغییر وضعیت یک پیام از طریق API.
     */
    public function updateStatus(?string $rawInput = null): void
    {
        try {
            $rawInput ??= (string) file_get_contents('php://input');

            $payload = json_decode(
                $rawInput,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'ساختار JSON معتبر نیست.'
            ]);
            return;
        }

        if (!is_array($payload)) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'اطلاعات ارسال شده معتبر نیست.'
            ]);
            return;
        }

        $id = filter_var(
            $payload['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $status = $payload['status'] ?? null;

        if (
            $id === false ||
            $id === null ||
            $id < 1 ||
            !is_string($status)
        ) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'شناسه پیام یا وضعیت معتبر نیست.'
            ]);
            return;
        }

        $allowedStatuses = [
            'unread',
            'read',
            'replied'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $this->jsonResponse(422, [
                'success' => false,
                'message' => 'وضعیت انتخاب شده معتبر نیست.'
            ]);
            return;
        }

        try {
            $updated = $this->message->updateStatus($id, $status);

            if (!$updated) {
                $this->jsonResponse(404, [
                    'success' => false,
                    'message' => 'پیام پیدا نشد یا وضعیت آن تغییر نکرد.'
                ]);
                return;
            }

            $this->jsonResponse(200, [
                'success' => true,
                'message' => 'وضعیت پیام با موفقیت تغییر کرد.',
                'data' => [
                    'id' => $id,
                    'status' => $status
                ]
            ]);
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());

            $this->jsonResponse(500, [
                'success' => false,
                'message' => 'هنگام تغییر وضعیت پیام خطایی رخ داد.'
            ]);
        }
    }


    /**
     * ارسال پاسخ JSON.
     *
     * @param int $statusCode
     * @param array<string, mixed> $data
     *
     * @return void
     */
    private function jsonResponse(
        int $statusCode,
        array $data
    ): void {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }
}
