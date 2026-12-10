<?php

declare(strict_types=1);

/**
 * نمای داشبورد مدیریت.
 *
 * @var string $adminName نام مدیر واردشده
 * @var string|null $success پیام موفقیت
 */
?>

<div class="container py-4"> 

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars(
                $success,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <h1 class="h3">داشبورد مدیریت</h1>

        <p class="text-secondary">
            خوش آمدید،
            <?= htmlspecialchars(
                $adminName,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>
    </div>

    <div class="row g-3">

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">پیام‌های دریافتی</h2>
                    <p class="text-secondary mb-0">
                        مدیریت پیام‌های ارسال‌شده از فرم تماس
                    </p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">پاسخ‌ها</h2>
                    <p class="text-secondary mb-0">
                        مشاهده و پیگیری پاسخ‌های ارسال‌شده
                    </p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">حساب مدیر</h2>
                    <p class="text-secondary mb-0">
                        مدیریت حساب و تنظیمات امنیتی
                    </p>
            </div>
        </div>

    </div>

</div>
