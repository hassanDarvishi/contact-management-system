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
                style="white-space: pre-wrap; line-height: 2;">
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

</div>