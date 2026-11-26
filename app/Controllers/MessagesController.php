<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Message;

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
}
