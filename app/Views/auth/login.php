<?php

declare(strict_types=1);

/**
 * صفحه ورود مدیر سیستم.
 *
 * @var string $csrfToken توکن امنیتی فرم
 * @var string|null $error پیام خطا
 */
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h1 class="h4 text-center mb-2">
                        ورود به پنل مدیریت
                    </h1>

                    <p class="text-secondary text-center mb-4">
                        لطفاً اطلاعات حساب خود را وارد کنید.
                    </p>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>
                    <?php endif; ?>

                    <form action="/admin/login" method="POST">

                        <input
                            type="hidden"
                            name="_csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                        <div class="mb-3">
                            <label
                                for="email"
                                class="form-label"
                            >
                                ایمیل
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                required
                                autocomplete="username"
                                maxlength="150"
                            >
                        </div>

                        <div class="mb-3">
                            <label
                                for="password"
                                class="form-label"
                            >
                                رمز عبور
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            ورود
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </div>
