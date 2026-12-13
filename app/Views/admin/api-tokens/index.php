<?php

declare(strict_types=1);

use Morilog\Jalali\Jalalian;

$escape = static function (mixed $value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp === false
        ? '—'
        : date('Y/m/d H:i', $timestamp);
};
?>

<link
    rel="stylesheet"
    href="/assets/libs/azar-datepicker/datepicker.min.css">

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">مدیریت توکن‌های API</h4>

                <p class="text-muted">
                    از این بخش می‌توانید توکن‌های دسترسی API خود را ایجاد و مدیریت کنید.
                </p>

                <div class="alert alert-info">
                    توکن خام فقط هنگام ایجاد نمایش داده می‌شود.
                    آن را در محل امنی نگهداری کنید؛ پس از بستن این صفحه
                    امکان مشاهده مجدد آن وجود ندارد.
                </div>

                <?php if (isset($newToken) && is_array($newToken)): ?>
                    <div class="alert alert-success">
                        <h5>توکن جدید با موفقیت آماده شد.</h5>

                        <p>
                            این توکن را همین حالا کپی و در محل امنی ذخیره کنید.
                        </p>

                        <label for="new-api-token">
                            توکن دسترسی
                        </label>

                        <input
                            type="text"
                            id="new-api-token"
                            class="form-control"
                            value="<?= $escape($newToken['token'] ?? '') ?>"
                            readonly
                            dir="ltr"
                            onclick="this.select()">

                        <button
                            type="button"
                            class="btn btn-success mt-2"
                            onclick="
                                const tokenInput = document.getElementById('new-api-token');
                                tokenInput.select();
                                navigator.clipboard.writeText(tokenInput.value);
                            ">
                            کپی توکن
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">ایجاد توکن جدید</h4>

                <form
                    action="/admin/api-tokens/create"
                    method="POST">

                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= $escape($csrfToken ?? '') ?>">

                    <div class="form-group">
                        <label for="token-name">
                            نام توکن
                        </label>

                        <input
                            type="text"
                            id="token-name"
                            name="name"
                            class="form-control"
                            maxlength="100"
                            required
                            placeholder="مثلاً اتصال Postman">

                        <small class="form-text text-muted">
                            نامی برای شناسایی این توکن انتخاب کنید.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="token-expiry">
                            تاریخ انقضا
                        </label>

                        <input
                            type="text"
                            id="token-expiry"
                            class="form-control jalali-datepicker"
                            data-hidden-input="token-expiry-gregorian"
                            placeholder="سال/ماه/روز ساعت:دقیقه"
                            autocomplete="off"
                            readonly>

                        <input
                            type="hidden"
                            id="token-expiry-gregorian"
                            name="expires_at"
                            value="">

                        <small class="form-text text-muted">
                            در صورت خالی گذاشتن، توکن تاریخ انقضا نخواهد داشت.
                        </small>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary">
                        ایجاد توکن
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title mb-0">
                        توکن‌های من
                    </h4>

                    <span class="badge badge-info">
                        تعداد: <?= (int) ($total ?? 0) ?>
                    </span>
                </div>

                <?php if (empty($tokens)): ?>
                    <div class="alert alert-info">
                        هنوز هیچ توکنی ایجاد نکرده‌اید.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>شناسه</th>
                                    <th>نام توکن</th>
                                    <th>وضعیت</th>
                                    <th>آخرین استفاده</th>
                                    <th>تاریخ انقضا</th>
                                    <th>تاریخ ایجاد</th>
                                    <th>عملیات</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($tokens as $token): ?>
                                    <?php
                                    $isRevoked = !empty($token['revoked_at']);
                                    $isExpired = false;
                                    $replacementExpiry = '';
                                    $replacementExpiryJalali = '';

                                    if (!empty($token['expires_at'])) {
                                        $expiryTimestamp = strtotime($token['expires_at']);

                                        if ($expiryTimestamp !== false) {
                                            $isExpired = $expiryTimestamp <= time();

                                            $replacementExpiry = date(
                                                'Y-m-d\TH:i',
                                                $expiryTimestamp
                                            );

                                            $replacementExpiryJalali = Jalalian::fromDateTime(
                                                $token['expires_at']
                                            )->format('Y/m/d H:i');
                                        }
                                    }

                                    $tokenId = (int) $token['id'];
                                    $replacementInputId = 'token-expiry-display-' . $tokenId;
                                    $replacementHiddenId = 'token-expiry-gregorian-' . $tokenId;
                                    ?>

                                    <tr>
                                        <td>
                                            <?= $tokenId ?>
                                        </td>

                                        <td>
                                            <?= $escape($token['name']) ?>
                                        </td>

                                        <td>
                                            <?php if ($isRevoked): ?>
                                                <span class="badge badge-danger">
                                                    لغو شده
                                                </span>
                                            <?php elseif ($isExpired): ?>
                                                <span class="badge badge-warning">
                                                    منقضی شده
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-success">
                                                    فعال
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= $formatDate($token['last_used_at'] ?? null) ?>
                                        </td>

                                        <td>
                                            <?= $formatDate($token['expires_at'] ?? null) ?>
                                        </td>

                                        <td>
                                            <?= $formatDate($token['created_at'] ?? null) ?>
                                        </td>

                                        <td>
                                            <?php if (!$isRevoked && !$isExpired): ?>

                                                <form
                                                    action="/admin/api-tokens/replace"
                                                    method="POST"
                                                    class="mb-2"
                                                    onsubmit="return confirm('با جایگزینی، توکن قبلی فوراً باطل می‌شود. آیا ادامه می‌دهید؟');">

                                                    <input
                                                        type="hidden"
                                                        name="_csrf_token"
                                                        value="<?= $escape($csrfToken ?? '') ?>">

                                                    <input
                                                        type="hidden"
                                                        name="token_id"
                                                        value="<?= $tokenId ?>">

                                                    <div class="form-group mb-2">
                                                        <label>
                                                            نام توکن جدید
                                                        </label>

                                                        <input
                                                            type="text"
                                                            name="name"
                                                            class="form-control form-control-sm"
                                                            maxlength="100"
                                                            required
                                                            value="<?= $escape($token['name']) ?>">
                                                    </div>

                                                    <div class="form-group mb-2">
                                                        <label for="<?= $escape($replacementInputId) ?>">
                                                            تاریخ انقضای توکن جدید
                                                        </label>

                                                        <input
                                                            type="text"
                                                            id="<?= $escape($replacementInputId) ?>"
                                                            class="form-control form-control-sm jalali-datepicker"
                                                            data-hidden-input="<?= $escape($replacementHiddenId) ?>"
                                                            placeholder="سال/ماه/روز ساعت:دقیقه"
                                                            autocomplete="off"
                                                            readonly
                                                            value="<?= $escape($replacementExpiryJalali) ?>">

                                                        <input
                                                            type="hidden"
                                                            id="<?= $escape($replacementHiddenId) ?>"
                                                            name="expires_at"
                                                            value="<?= $escape($replacementExpiry) ?>">
                                                    </div>

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-warning">
                                                        جایگزینی توکن
                                                    </button>
                                                </form>

                                                <form
                                                    action="/admin/api-tokens/revoke"
                                                    method="POST"
                                                    onsubmit="return confirm('آیا از لغو این توکن مطمئن هستید؟');">

                                                    <input
                                                        type="hidden"
                                                        name="_csrf_token"
                                                        value="<?= $escape($csrfToken ?? '') ?>">

                                                    <input
                                                        type="hidden"
                                                        name="token_id"
                                                        value="<?= $tokenId ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-danger">
                                                        لغو توکن
                                                    </button>
                                                </form>

                                            <?php else: ?>

                                                <form
                                                    action="/admin/api-tokens/delete"
                                                    method="POST"
                                                    onsubmit="return confirm('حذف دائمی است و امکان بازگردانی توکن وجود ندارد. آیا ادامه می‌دهید؟');">

                                                    <input
                                                        type="hidden"
                                                        name="_csrf_token"
                                                        value="<?= $escape($csrfToken ?? '') ?>">

                                                    <input
                                                        type="hidden"
                                                        name="token_id"
                                                        value="<?= $tokenId ?>">

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-outline-danger">
                                                        حذف دائمی
                                                    </button>
                                                </form>

                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (($totalPages ?? 1) > 1): ?>
                        <nav aria-label="صفحه‌بندی توکن‌ها">
                            <ul class="pagination justify-content-center">

                                <?php if ($currentPage > 1): ?>
                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="/admin/api-tokens?page=<?= $currentPage - 1 ?>">
                                            قبلی
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                    <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>">
                                        <a
                                            class="page-link"
                                            href="/admin/api-tokens?page=<?= $pageNumber ?>">
                                            <?= $pageNumber ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($currentPage < $totalPages): ?>
                                    <li class="page-item">
                                        <a
                                            class="page-link"
                                            href="/admin/api-tokens?page=<?= $currentPage + 1 ?>">
                                            بعدی
                                        </a>
                                    </li>
                                <?php endif; ?>

                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="/assets/libs/azar-datepicker/datepicker.min.js"></script>

<script>
(function () {
    'use strict';

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function updateGregorianValue(data, hiddenInput) {
        if (!data || !(data.nativeDate instanceof Date)) {
            return;
        }

        const date = data.nativeDate;

        if (Number.isNaN(date.getTime())) {
            return;
        }

        hiddenInput.value =
            date.getFullYear() + '-' +
            pad(date.getMonth() + 1) + '-' +
            pad(date.getDate()) + 'T' +
            pad(date.getHours()) + ':' +
            pad(date.getMinutes());
    }

    document.querySelectorAll('.jalali-datepicker').forEach(function (input) {
        const hiddenInputId = input.dataset.hiddenInput;
        const hiddenInput = document.getElementById(hiddenInputId);

        if (!hiddenInput || typeof AzarDatepicker === 'undefined') {
            return;
        }

        const picker = new AzarDatepicker({
            selector: '#' + input.id,
            calendar: 'jalali',
            mode: 'datetime',
            inputFormat: 'YYYY/MM/DD HH:mm',
            outputFormat: 'YYYY/MM/DD HH:mm',
            rtl: true,
            onChange: function (data) {
                updateGregorianValue(data, hiddenInput);
            },
            onSelect: function (data) {
                updateGregorianValue(data, hiddenInput);
            }
        });

        if (
            input.value.trim() !== '' &&
            typeof picker.setValueFromString === 'function'
        ) {
            picker.setValueFromString(input.value);
        }
    });
})();
</script>
