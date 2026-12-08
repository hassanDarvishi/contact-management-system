<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Message;
use App\Core\Csrf;
use App\Core\Session;

/**
 * مدیریت فهرست و عملیات پیام‌های دریافتی.
 */
class MessagesController
{
    /**
     * مدل پیام‌ها.
     *
     * @var Message
     */
    private Message $message;

    /**
     * ساخت کنترلر پیام‌ها.
     *
     * @param Message $message مدل پیام‌ها
     * @return void
     */
    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    /**
     * نمایش فهرست پیام‌ها با جست‌وجو، فیلتر و صفحه‌بندی.
     *
     * @return void
     */
    public function index(): void
    {
        $page = filter_input(
            INPUT_GET,
            'page',
            FILTER_VALIDATE_INT
        );

        $page = max(1, $page ?: 1);

        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? 'all';

        if (!is_string($search)) {
            $search = '';
        }

        if (!is_string($status)) {
            $status = 'all';
        }

        $search = trim($search);

        $allowedStatuses = [
            'all',
            'unread',
            'read',
            'replied',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $perPage = 10;

        $totalMessages = $this->message->countMessages(
            $search,
            $status
        );

        $totalPages = max(
            1,
            (int) ceil($totalMessages / $perPage)
        );

        $page = min($page, $totalPages);

        $messages = $this->message->paginate(
            $page,
            $perPage,
            $search,
            $status
        );

        View::render('admin/messages/index', [
            'messages' => $messages,
            'search' => $search,
            'status' => $status,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalMessages' => $totalMessages,
        ], 'admin');
    }

    /**
     * نمایش جزئیات یک پیام فعال.
     *
     * شناسه پیام از پارامتر id در Query String دریافت می‌شود.
     *
     * @return void
     */

    public function show(): void
    {
        $id = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id < 1) {
            http_response_code(400);

            echo "شناسه پیام نامعتبر است.";
            return;
        }
        $message = $this->message->findById($id);

        if ($message === null) {
            http_response_code(400);

            echo 'پیام مورد نظر یافت نشد.';
            return;
        }

        view::render('admin/messages/show', [
            'message' => $message,
        ], 'admin');
    }

    /**
     * تغییر وضعیت یک پیام از طریق درخواست POST.
     *
     * پس از اعتبارسنجی درخواست و توکن CSRF،
     * وضعیت پیام را به‌روزرسانی می‌کند.
     *
     * @return void
     */
    public function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD']    !== 'POST') {
            http_response_code(405);
            return;
        }

        $token = $_POST['_token'] ?? null;

        if (!Csrf::validate($token)) {
            http_response_code(419);
            Session::flash('error', 'درخواست معتبر نیست.');

            header('Location: /admin/messages');
            exit;
        }

        $id = filter_input(
            INPUT_POST,
            'id',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? null;

        if (
            $id === false ||
            $id === null ||
            $id < 1 ||
            !is_string($status)
        ) {
            Session::flash('error', 'اطلاعات ارسال شده معتبر نمی باشد.');
            header('Location: /admin/messages');
            exit;
        }
        $allowedStatuses = [
            'unread',
            'read',
            'replied'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            Session::flash('error', 'وضعیت انتخاب شده معتبر نیست.');
            header('Location: /admin/messages');
            exit;
        }

        try {
            $updated = $this->message->updateStatus($id, $status);
            if (!$updated) {
                Session::flash('error', 'پیام پیدا نشد یا وضعیت آن تغییر نکرد.');
            } else {
                Session::flash('success', 'وضعیت پیام با موفقیت تغییر کرد.');
            }
            Csrf::regenerate();

            header('Location: /admin/messages/show?id=' . $id);
            exit;
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());

            Session::flash('error', 'هنگام تغییر وضعیت پیام خطایی رخ داد.');

            header('Location: /admin/messages/show?id=' . $id);
            exit;
        }
    }
}
