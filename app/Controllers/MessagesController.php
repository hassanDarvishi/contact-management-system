<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Message;
use App\Core\Csrf;
use App\Core\Session;
use App\Services\MailService;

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
     * سرویس ارسال ایمیل.
     *
     * @var MailService
     */
    private MailService $mailService;
    /**
     * ساخت کنترلر پیام‌ها.
     *
     * @param Message $message مدل پیام‌ها
     * @return void
     */
    /**
     * ساخت کنترلر پیام‌ها.
     *
     * @param Message $message مدل پیام‌ها
     * @param MailService $mailService سرویس ارسال ایمیل
     * @return void
     */
    public function __construct(
        Message $message,
        MailService $mailService
    ) {
        $this->message = $message;
        $this->mailService = $mailService;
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

        $trashCount = $this->message->countTrash();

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
            'trashCount' => $trashCount,
        ], 'admin');
    }

    /**
     * نمایش جزئیات پیام و تاریخچه پاسخ‌های آن.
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
            echo 'شناسه پیام نامعتبر است.';
            return;
        }

        $message = $this->message->findById($id);

        if ($message === null) {
            http_response_code(404);
            echo 'پیام مورد نظر یافت نشد.';
            return;
        }

        $replies = $this->message->getRepliesByMessageId($id);

        View::render('admin/messages/show', [
            'message' => $message,
            'replies' => $replies,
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
    /**
     * ثبت پاسخ مدیر و تلاش برای ارسال آن به ایمیل کاربر.
     *
     * پاسخ ابتدا در دیتابیس ذخیره می‌شود تا در صورت شکست ارسال ایمیل
     * از بین نرود.
     *
     * @return void
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function reply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

        $messageId = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $replyBody = $_POST['reply'] ?? null;

        if (
            $messageId === false ||
            $messageId === null ||
            $messageId < 1 ||
            !is_string($replyBody) ||
            trim($replyBody) === ''
        ) {
            Session::flash(
                'error',
                'شناسه پیام یا متن پاسخ معتبر نیست.'
            );

            header('Location: /admin/messages');
            exit;
        }

        $adminId = filter_var(
            Session::get('admin_id'),
            FILTER_VALIDATE_INT
        );

        if ($adminId === false || $adminId === null || $adminId < 1) {
            http_response_code(403);

            Session::flash(
                'error',
                'برای انجام این عملیات باید وارد حساب مدیریت شوید.'
            );

            header('Location: /admin/login');
            exit;
        }

        try {
            $message = $this->message->findById($messageId);

            if ($message === null) {
                http_response_code(404);

                Session::flash('error', 'پیام مورد نظر یافت نشد.');

                header('Location: /admin/messages');
                exit;
            }

            // ابتدا پاسخ را در دیتابیس ذخیره می‌کنیم.
            $replyId = $this->message->createReply(
                $messageId,
                $adminId,
                trim($replyBody)
            );

            // سپس تلاش می‌کنیم ایمیل را برای کاربر ارسال کنیم.
            $sent = $this->mailService->sendReplyToUser(
                $messageId,
                (string) $message['name'],
                (string) $message['email'],
                (string) $message['subject'],
                trim($replyBody)
            );

            if ($sent) {
                $this->message->updateReplyEmailStatus(
                    $replyId,
                    'sent'
                );

                $this->message->updateStatus(
                    $messageId,
                    'replied'
                );

                Session::flash(
                    'success',
                    'پاسخ با موفقیت ثبت و به ایمیل کاربر ارسال شد.'
                );
            } else {
                $this->message->updateReplyEmailStatus(
                    $replyId,
                    'failed',
                    'ارسال ایمیل ناموفق بود. امکان تلاش مجدد وجود دارد.'
                );

                Session::flash(
                    'error',
                    'پاسخ ذخیره شد، اما ارسال ایمیل ناموفق بود.'
                );
            }

            Csrf::regenerate();

            header(
                'Location: /admin/messages/show?id=' . $messageId
            );
            exit;
        } catch (\PDOException $exception) {
            error_log(
                'Message reply database error: ' . $exception->getMessage()
            );

            Session::flash(
                'error',
                'هنگام ثبت پاسخ خطایی در دیتابیس رخ داد.'
            );

            header(
                'Location: /admin/messages/show?id=' . $messageId
            );
            exit;
        }
    }

    /**
     * ارسال مجدد ایمیل یک پاسخ ناموفق.
     *
     * پاسخ جدیدی در دیتابیس ایجاد نمی‌کند و از همان پاسخ ذخیره‌شده استفاده می‌کند.
     *
     * @return void
     *
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function retryReply(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

        $replyId = filter_var(
            $_POST['reply_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $replyId === false ||
            $replyId === null ||
            $replyId < 1
        ) {
            Session::flash('error', 'شناسه پاسخ معتبر نیست.');

            header('Location: /admin/messages');
            exit;
        }

        $adminId = filter_var(
            Session::get('admin_id'),
            FILTER_VALIDATE_INT
        );

        if ($adminId === false || $adminId === null || $adminId < 1) {
            http_response_code(403);

            Session::flash(
                'error',
                'برای انجام این عملیات باید وارد حساب مدیریت شوید.'
            );

            header('Location: /admin/login');
            exit;
        }

        $messageId = null;

        try {
            $reply = $this->message->findReplyForRetry($replyId);

            if ($reply === null) {
                Session::flash('error', 'پاسخ مورد نظر یافت نشد.');

                header('Location: /admin/messages');
                exit;
            }

            $messageId = (int) $reply['message_id'];

            if ($reply['email_status'] !== 'failed') {
                Session::flash(
                    'error',
                    'فقط پاسخ‌هایی که ارسال آن‌ها ناموفق بوده قابل تلاش مجدد هستند.'
                );

                header(
                    'Location: /admin/messages/show?id=' . $messageId
                );
                exit;
            }

            $sent = $this->mailService->sendReplyToUser(
                $messageId,
                (string) $reply['name'],
                (string) $reply['email'],
                (string) $reply['subject'],
                (string) $reply['reply_body']
            );

            if ($sent) {
                $this->message->updateReplyEmailStatus(
                    $replyId,
                    'sent'
                );

                $this->message->updateStatus(
                    $messageId,
                    'replied'
                );

                Session::flash(
                    'success',
                    'ایمیل پاسخ با موفقیت ارسال شد.'
                );
            } else {
                $this->message->updateReplyEmailStatus(
                    $replyId,
                    'failed',
                    'ارسال مجدد ایمیل ناموفق بود.'
                );

                Session::flash(
                    'error',
                    'ارسال مجدد ایمیل ناموفق بود. لطفاً تنظیمات ایمیل را بررسی کنید.'
                );
            }

            Csrf::regenerate();

            header(
                'Location: /admin/messages/show?id=' . $messageId
            );
            exit;
        } catch (\PDOException $exception) {
            error_log(
                'Message reply retry database error: ' .
                    $exception->getMessage()
            );

            Session::flash(
                'error',
                'در تلاش مجدد برای ارسال پاسخ خطایی در دیتابیس رخ داد.'
            );

            header(
                'Location: ' .
                    ($messageId !== null
                        ? '/admin/messages/show?id=' . $messageId
                        : '/admin/messages')
            );
            exit;
        }
    }


    /**
     * نمایش پیام‌های حذف‌شده در سطل زباله با قابلیت جست‌وجو و صفحه‌بندی.
     *
     * @return void
     */
    public function trash(): void
    {
        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $page = max(1, $page ?: 1);

        $search = $_GET['search'] ?? '';

        if (!is_string($search)) {
            $search = '';
        }

        $search = trim($search);
        $perPage = 10;

        $totalMessages = $this->message->countTrash($search);

        $totalPages = max(
            1,
            (int) ceil($totalMessages / $perPage)
        );

        $page = min($page, $totalPages);

        $messages = $this->message->paginateTrash(
            $page,
            $perPage,
            $search
        );

        View::render('admin/messages/trash', [
            'messages' => $messages,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalMessages' => $totalMessages,
        ], 'admin');
    }

    /**
     * انتقال یک پیام فعال به سطل زباله.
     *
     * @return void
     */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id < 1) {
            Session::flash('error', 'شناسه پیام معتبر نیست.');
            header('Location: /admin/messages');
            exit;
        }

        try {
            $deleted = $this->message->softDelete($id);

            if ($deleted) {
                Session::flash(
                    'success',
                    'پیام با موفقیت به سطل زباله منتقل شد.'
                );
            } else {
                Session::flash(
                    'error',
                    'پیام پیدا نشد یا قبلاً حذف شده است.'
                );
            }

            Csrf::regenerate();

            header('Location: /admin/messages');
            exit;
        } catch (\PDOException $exception) {
            error_log(
                'Message soft delete error: ' . $exception->getMessage()
            );

            Session::flash(
                'error',
                'هنگام انتقال پیام به سطل زباله خطایی رخ داد.'
            );

            header('Location: /admin/messages');
            exit;
        }
    }

    /**
     * بازگردانی یک پیام از سطل زباله.
     *
     * @return void
     */
    public function restore(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $token = $_POST['_token'] ?? null;

        if (!Csrf::validate($token)) {
            http_response_code(419);
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/messages/trash');
            exit;
        }

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id < 1) {
            Session::flash('error', 'شناسه پیام معتبر نیست.');
            header('Location: /admin/messages/trash');
            exit;
        }

        try {
            $restored = $this->message->restore($id);

            if ($restored) {
                Session::flash(
                    'success',
                    'پیام با موفقیت بازیابی شد.'
                );
            } else {
                Session::flash(
                    'error',
                    'پیام پیدا نشد یا قبلاً بازیابی شده است.'
                );
            }

            Csrf::regenerate();

            header('Location: /admin/messages/trash');
            exit;
        } catch (\PDOException $exception) {
            error_log(
                'Message restore error: ' . $exception->getMessage()
            );

            Session::flash(
                'error',
                'هنگام بازیابی پیام خطایی رخ داد.'
            );

            header('Location: /admin/messages/trash');
            exit;
        }
    }

    /**
     * حذف دائمی یک پیام از سطل زباله.
     *
     * با توجه به رابطه کلید خارجی، پاسخ‌های مرتبط با پیام نیز
     * به‌صورت آبشاری از دیتابیس حذف خواهند شد.
     *
     * @return void
     */
    public function forceDelete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $token = $_POST['_token'] ?? null;

        if (!Csrf::validate($token)) {
            http_response_code(419);
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/messages/trash');
            exit;
        }

        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id < 1) {
            Session::flash('error', 'شناسه پیام معتبر نیست.');
            header('Location: /admin/messages/trash');
            exit;
        }

        try {
            $deleted = $this->message->forceDelete($id);

            if ($deleted) {
                Session::flash(
                    'success',
                    'پیام و پاسخ‌های مرتبط با آن برای همیشه حذف شدند.'
                );
            } else {
                Session::flash(
                    'error',
                    'پیام پیدا نشد یا در سطل زباله قرار ندارد.'
                );
            }

            Csrf::regenerate();

            header('Location: /admin/messages/trash');
            exit;
        } catch (\PDOException $exception) {
            error_log(
                'Message permanent delete error: ' .
                    $exception->getMessage()
            );

            Session::flash(
                'error',
                'هنگام حذف دائمی پیام خطایی رخ داد.'
            );

            header('Location: /admin/messages/trash');
            exit;
        }
    }
}
