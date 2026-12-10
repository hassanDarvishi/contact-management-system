<?php

declare(strict_types=1);

/**
 * صفحه فهرست پیام‌های دریافتی.
 *
 * @var array<int, array<string, mixed>> $messages
 * @var string $search
 * @var string $status
 * @var int $page
 * @var int $totalPages 
 * @var int $totalMessages
 * @var int $trashCount
 */

$statusLabels = [
    'unread' => 'خوانده نشده',
    'read' => 'خوانده شده',
    'replied' => 'پاسخ داده شده',
];

$statusClasses = [
    'unread' => 'bg-warning text-dark',
    'read' => 'bg-secondary',
    'replied' => 'bg-success',
];

?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">پیام‌های دریافتی</h1>
            <p class="text-secondary mb-0">
                مدیریت پیام‌های ارسال‌شده از فرم تماس
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="/admin/messages/trash" class="btn btn-outline-danger">
                <i class="bi bi-trash"></i>
                سطل زباله

                <span class="badge bg-danger ms-1">
                    <?= (int) $trashCount ?>
                </span>
            </a>

            <div class="badge bg-primary fs-6">
                تعداد پیام‌ها: <?= (int) $totalMessages ?>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">

            <form method="GET" action="/admin/messages">
                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label for="search" class="form-label">
                            جست‌وجو
                        </label>

                        <input
                            type="search"
                            class="form-control"
                            id="search"
                            name="search"
                            value="<?= htmlspecialchars(
                                        $search,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            placeholder="نام، ایمیل یا موضوع پیام">
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="status" class="form-label">
                            وضعیت پیام
                        </label>

                        <select
                            class="form-select"
                            id="status"
                            name="status">
                            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>
                                همه پیام‌ها
                            </option>

                            <option value="unread" <?= $status === 'unread' ? 'selected' : '' ?>>
                                خوانده نشده
                            </option>

                            <option value="read" <?= $status === 'read' ? 'selected' : '' ?>>
                                خوانده شده
                            </option>

                            <option value="replied" <?= $status === 'replied' ? 'selected' : '' ?>>
                                پاسخ داده شده
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            اعمال فیلتر
                        </button>

                        <a href="/admin/messages" class="btn btn-outline-secondary">
                            پاک کردن
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <div class="card shadow-sm border-0">

        <div class="card-body p-0">

            <?php if (empty($messages)): ?>

                <div class="text-center py-5">
                    <h2 class="h5">پیامی پیدا نشد</h2>
                    <p class="text-secondary mb-0">
                        با تغییر عبارت جست‌وجو یا فیلتر دوباره تلاش کنید.
                    </p>
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>نام</th>
                                <th>ایمیل</th>
                                <th>موضوع</th>
                                <th>وضعیت</th>
                                <th>تاریخ</th>
                                <th>عملیات</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($messages as $message): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars(
                                            $message['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $message['email'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $message['subject'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= $statusClasses[$message['status']] ?? 'bg-secondary' ?>">
                                            <?= htmlspecialchars(
                                                $statusLabels[$message['status']] ?? 'نامشخص',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $message['created_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>
                                    <td>
                                        <a
                                            href="/admin/messages/show?id=<?= (int) $message['id'] ?>"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                            مشاهده
                                        </a>
                                        <form
                                            method="POST"
                                            action="/admin/messages/delete"
                                            class="d-inline"
                                            onsubmit="return confirm('آیا از انتقال این پیام به سطل زباله مطمئن هستید؟');">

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

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                                حذف
                                            </button>
                                        </form>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

        </div>

    </div>

    <?php if ($totalPages > 1): ?>

        <?php
        $queryParameters = [
            'search' => $search,
            'status' => $status,
        ];
        ?>

        <nav class="mt-4" aria-label="صفحه‌بندی پیام‌ها">
            <ul class="pagination justify-content-center flex-wrap">

                <?php if ($page > 1): ?>

                    <?php
                    $queryParameters['page'] = $page - 1;
                    $previousUrl = '/admin/messages?' . http_build_query($queryParameters);
                    ?>

                    <li class="page-item">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8') ?>">
                            قبلی
                        </a>
                    </li>

                <?php endif; ?>

                <li class="page-item disabled">
                    <span class="page-link">
                        صفحه <?= $page ?> از <?= $totalPages ?>
                    </span>
                </li>

                <?php if ($page < $totalPages): ?>

                    <?php
                    $queryParameters['page'] = $page + 1;
                    $nextUrl = '/admin/messages?' . http_build_query($queryParameters);
                    ?>

                    <li class="page-item">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>">
                            بعدی
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </nav>

    <?php endif; ?>

</div>