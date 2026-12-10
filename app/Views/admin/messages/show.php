<?php

declare(strict_types=1);

/**
 * @var array<string, mixed> $message
 */

$statusLabels = [
    'unread' => 'خوانده‌نشده',
    'read' => 'خوانده‌شده',
    'replied' => 'پاسخ‌داده‌شده',
];

$statusLabel = $statusLabels[$message['status']] ?? 'نامشخص';

?>

<div class="container-fluid" dir="rtl">

    <?php if ($success = \App\Core\Session::getFlash('success')): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error = \App\Core\Session::getFlash('error')): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 mb-0">جزئیات پیام</h1>

        <a
            href="/admin/messages"
            class="btn btn-outline-secondary">
            بازگشت به فهرست پیام‌ها
        </a>
    </div>

    <div class="card shadow-sm">

        <div class="card-header">
            <strong>اطلاعات فرستنده</strong>
        </div>

        <div class="card-body">

            <div class="row mb-3">
                <div class="col-md-3 fw-bold">نام فرستنده:</div>
                <div class="col-md-9">
                    <?= htmlspecialchars(
                        (string) $message['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 fw-bold">ایمیل:</div>
                <div class="col-md-9">
                    <?= htmlspecialchars(
                        (string) $message['email'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 fw-bold">موضوع:</div>
                <div class="col-md-9">
                    <?= htmlspecialchars(
                        (string) $message['subject'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 fw-bold">وضعیت:</div>
                <div class="col-md-9">
                    <?= htmlspecialchars(
                        $statusLabel,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 fw-bold">تاریخ دریافت:</div>
                <div class="col-md-9">
                    <?= htmlspecialchars(
                        (string) $message['created_at'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </div>

            <hr>

            <h2 class="h6 mb-3">متن پیام</h2>

            <div class="border rounded p-3 bg-light"
                style="line-height: 2;">
                <?= htmlspecialchars(
                    (string) $message['message'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <strong>تغییر وضعیت پیام</strong>
        </div>

        <div class="card-body">

            <form method="POST" action="/admin/messages/status">

                <input
                    type="hidden"
                    name="_token"
                    value="<?= htmlspecialchars(
                                \App\Core\Csrf::token(),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $message['id'] ?>">

                <div class="row g-3 align-items-end">

                    <div class="col-md-6">
                        <label for="message-status" class="form-label">
                            وضعیت جدید
                        </label>

                        <select
                            name="status"
                            id="message-status"
                            class="form-select"
                            required>
                            <option
                                value="unread"
                                <?= $message['status'] === 'unread' ? 'selected' : '' ?>>
                                خوانده نشده
                            </option>

                            <option
                                value="read"
                                <?= $message['status'] === 'read' ? 'selected' : '' ?>>
                                خوانده شده
                            </option>

                            <option
                                value="replied"
                                <?= $message['status'] === 'replied' ? 'selected' : '' ?>>
                                پاسخ داده شده
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">
                            ذخیره تغییرات
                        </button>
                    </div>

                </div>

            </form>

        </div>
    </div>


    <?php
    $emailStatusLabels = [
        'pending' => 'در انتظار ارسال',
        'sent' => 'ارسال‌شده',
        'failed' => 'ارسال ناموفق',
    ];
    ?>

    <!-- Reply history -->
    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <strong>تاریخچه پاسخ‌ها</strong>
        </div>

        <div class="card-body">

            <?php if (empty($replies)): ?>
                <div class="alert alert-info mb-0">
                    هنوز پاسخی برای این پیام ثبت نشده است.
                </div>
            <?php else: ?>

                <?php foreach ($replies as $reply): ?>
                    <div class="border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between flex-wrap mb-3">
                            <strong>
                                <?= htmlspecialchars(
                                    (string) $reply['admin_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <small class="text-muted">
                                <?= htmlspecialchars(
                                    (string) $reply['created_at'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </small>
                        </div>

                        <div style="white-space: pre-wrap; line-height: 2;"><?=
                                                                            htmlspecialchars(
                                                                                (string) $reply['body'],
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                            )
                                                                            ?></div>

                        <hr>

                        <div>
                            <strong>وضعیت ایمیل:</strong>

                            <?php
                            $emailStatus = (string) $reply['email_status'];
                            $emailStatusLabel = $emailStatusLabels[$emailStatus]
                                ?? 'نامشخص';
                            ?>

                            <span class="badge bg-secondary">
                                <?= htmlspecialchars(
                                    $emailStatusLabel,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>
                        </div>

                        <?php if (!empty($reply['sent_at'])): ?>
                            <small class="text-muted d-block mt-2">
                                زمان ارسال:
                                <?= htmlspecialchars(
                                    (string) $reply['sent_at'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </small>
                        <?php endif; ?>

                        <?php if (
                            $emailStatus === 'failed' &&
                            !empty($reply['last_error'])
                        ): ?>
                            <div class="alert alert-danger mt-3 mb-0">
                                <?= htmlspecialchars(
                                    (string) $reply['last_error'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($emailStatus === 'failed'): ?>
                            <form
                                action="/admin/messages/retry-reply"
                                method="POST"
                                class="mt-3"
                                onsubmit="return confirm('آیا از ارسال مجدد این پاسخ اطمینان دارید؟');">
                                <input
                                    type="hidden"
                                    name="_token"
                                    value="<?= htmlspecialchars(
                                                \App\Core\Csrf::token(),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">

                                <input
                                    type="hidden"
                                    name="reply_id"
                                    value="<?= (int) $reply['id'] ?>">

                                <button
                                    type="submit"
                                    class="btn btn-warning btn-sm">
                                    تلاش مجدد برای ارسال ایمیل
                                </button>
                            </form>
                        <?php endif; ?>


                    </div>
                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

    <!-- Reply form -->
    <div class="card shadow-sm mt-4 mb-4">
        <div class="card-header">
            <strong>ارسال پاسخ به کاربر</strong>
        </div>

        <div class="card-body">

            <form method="POST" action="/admin/messages/reply">

                <input
                    type="hidden"
                    name="_token"
                    value="<?= htmlspecialchars(
                                \App\Core\Csrf::token(),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $message['id'] ?>">

                <div class="mb-3">
                    <label for="reply" class="form-label">
                        متن پاسخ
                    </label>

                    <textarea
                        name="reply"
                        id="reply"
                        class="form-control"
                        rows="6"
                        maxlength="10000"
                        placeholder="متن پاسخ خود را بنویسید..."
                        required></textarea>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-send"></i>
                    ثبت و ارسال پاسخ
                </button>

            </form>

        </div>
    </div>

</div>