<?php

declare(strict_types=1);

/**
 * صفحه سطل زباله پیام‌ها.
 *
 * @var array<int, array<string, mixed>> $messages
 * @var string $search
 * @var int $page
 * @var int $totalPages
 * @var int $totalMessages
 */

?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">سطل زباله</h1>
            <p class="text-secondary mb-0">
                پیام‌های حذف‌شده در این بخش نگهداری می‌شوند.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="/admin/messages" class="btn btn-outline-primary">
                <i class="bi bi-arrow-right"></i>
                بازگشت به پیام‌ها
            </a>

            <span class="badge bg-danger fs-6">
                تعداد پیام‌ها: <?= (int) $totalMessages ?>
            </span>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="/admin/messages/trash">
                <div class="row g-3">
                    <div class="col-12 col-md-9">
                        <label for="search" class="form-label">
                            جست‌وجو در پیام‌های حذف‌شده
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

                    <div class="col-12 col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            جست‌وجو
                        </button>

                        <a
                            href="/admin/messages/trash"
                            class="btn btn-outline-secondary">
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
                    <i class="bi bi-trash3 fs-1 text-secondary"></i>

                    <h2 class="h5 mt-3">سطل زباله خالی است</h2>

                    <p class="text-secondary mb-0">
                        هیچ پیام حذف‌شده‌ای برای نمایش وجود ندارد.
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
                                <th>تاریخ حذف</th>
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
                                        <?= htmlspecialchars(
                                            $message['deleted_at'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <div class="d-flex flex-wrap gap-2">

                                            <form
                                                method="POST"
                                                action="/admin/messages/restore"
                                                onsubmit="return confirm('آیا از بازیابی این پیام اطمینان دارید؟');">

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

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-success">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                    بازیابی
                                                </button>
                                            </form>

                                            <form
                                                method="POST"
                                                action="/admin/messages/force-delete"
                                                onsubmit="return confirm('این پیام و پاسخ‌های آن برای همیشه حذف خواهند شد. آیا مطمئن هستید؟');">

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

                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i>
                                                    حذف دائمی
                                                </button>
                                            </form>

                                        </div>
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
        ];
        ?>

        <nav class="mt-4" aria-label="صفحه‌بندی سطل زباله">
            <ul class="pagination justify-content-center flex-wrap">

                <?php if ($page > 1): ?>

                    <?php
                    $queryParameters['page'] = $page - 1;
                    $previousUrl = '/admin/messages/trash?' .
                        http_build_query($queryParameters);
                    ?>

                    <li class="page-item">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars(
                                $previousUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">
                            قبلی
                        </a>
                    </li>

                <?php endif; ?>

                <li class="page-item disabled">
                    <span class="page-link">
                        صفحه <?= (int) $page ?> از <?= (int) $totalPages ?>
                    </span>
                </li>

                <?php if ($page < $totalPages): ?>

                    <?php
                    $queryParameters['page'] = $page + 1;
                    $nextUrl = '/admin/messages/trash?' .
                        http_build_query($queryParameters);
                    ?>

                    <li class="page-item">
                        <a
                            class="page-link"
                            href="<?= htmlspecialchars(
                                $nextUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">
                            بعدی
                        </a>
                    </li>

                <?php endif; ?>

            </ul>
        </nav>

    <?php endif; ?>

</div>
