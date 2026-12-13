<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Models\ApiToken;
use DateTimeImmutable;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * مدیریت توکن‌های دسترسی API در پنل مدیر.
 */
class ApiTokenController
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly ApiToken $apiTokenModel
    ) {}

    /**
     * نمایش فهرست توکن‌های مدیر.
     *
     * @return void
     */
    public function index(): void
    {
        $this->renderIndex();
    }

    /**
     * ایجاد توکن دسترسی جدید.
     *
     * @return void
     */
    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /admin/api-tokens');
            exit;
        }

        $adminId = (int) Session::get('admin_id', 0);

        $csrfToken = $_POST['_csrf_token'] ?? null;

        if (!Csrf::validate($csrfToken)) {
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        $name = $_POST['name'] ?? '';
        $expiryInput = $_POST['expires_at'] ?? '';

        if (!is_string($name) || !is_string($expiryInput)) {
            Session::flash('error', 'اطلاعات ارسال شده معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        try {
            $expiresAt = null;

            if (trim($expiryInput) !== '') {
                $expiresAt = DateTimeImmutable::createFromFormat(
                    '!Y-m-d\TH:i',
                    $expiryInput
                );

                $dateErrors = DateTimeImmutable::getLastErrors();

                if (
                    $expiresAt === false
                    || (
                        $dateErrors !== false
                        && (
                            $dateErrors['warning_count'] > 0
                            || $dateErrors['error_count'] > 0
                        )
                    )
                ) {
                    throw new InvalidArgumentException(
                        'تاریخ انقضا معتبر نیست.'
                    );
                }
            }

            $newToken = $this->apiTokenModel->create(
                $adminId,
                $name,
                $expiresAt
            );

            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');

            $this->renderIndex($newToken);
        } catch (InvalidArgumentException $exception) {
            Session::flash('error', $exception->getMessage());
            header('Location: /admin/api-tokens');
            exit;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            Session::flash('error', 'هنگام ایجاد توکن خطایی رخ داد.');
            header('Location: /admin/api-tokens');
            exit;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());

            Session::flash('error', 'خطای غیرمنتظره‌ای رخ داد.');
            header('Location: /admin/api-tokens');
            exit;
        }
    }

    /**
     * لغو توکن متعلق به مدیر جاری.
     *
     * @return void
     */
    public function revoke(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /admin/api-tokens');
            exit;
        }

        $csrfToken = $_POST['_csrf_token'] ?? null;

        if (!Csrf::validate($csrfToken)) {
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        $adminId = (int) Session::get('admin_id', 0);
        $tokenId = filter_var(
            $_POST['token_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($tokenId === false || $tokenId <= 0) {
            Session::flash('error', 'شناسه توکن معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        try {
            $revoked = $this->apiTokenModel->revoke(
                $tokenId,
                $adminId
            );

            if (!$revoked) {
                Session::flash(
                    'error',
                    'توکن پیدا نشد یا قبلاً لغو شده است.'
                );
            } else {
                Session::flash(
                    'success',
                    'توکن با موفقیت لغو شد.'
                );
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            Session::flash(
                'error',
                'هنگام لغو توکن خطایی رخ داد.'
            );
        }

        header('Location: /admin/api-tokens');
        exit;
    }

    /**
     * Replace an existing API token and display the new token once.
     *
     * @return void
     */
    /**
     * Permanently delete an inactive API token.
     *
     * @return void
     */
    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /admin/api-tokens');
            exit;
        }

        $csrfToken = $_POST['_csrf_token'] ?? null;

        if (!Csrf::validate($csrfToken)) {
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        $adminId = (int) Session::get('admin_id', 0);
        $tokenId = filter_var(
            $_POST['token_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($tokenId === false || $tokenId <= 0) {
            Session::flash('error', 'شناسه توکن معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        try {
            $deleted = $this->apiTokenModel->delete(
                $tokenId,
                $adminId
            );

            if (!$deleted) {
                Session::flash(
                    'error',
                    'توکن پیدا نشد یا امکان حذف آن وجود ندارد.'
                );
            } else {
                Session::flash('success', 'توکن با موفقیت حذف دائمی شد.');
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            Session::flash('error', 'هنگام حذف توکن خطایی رخ داد.');
        } catch (InvalidArgumentException $exception) {
            Session::flash('error', 'اطلاعات توکن معتبر نیست.');
        }

        header('Location: /admin/api-tokens');
        exit;
    }
    public function replace(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /admin/api-tokens');
            exit;
        }

        $adminId = (int) Session::get('admin_id', 0);

        $csrfToken = $_POST['_csrf_token'] ?? null;

        if (!Csrf::validate($csrfToken)) {
            Session::flash('error', 'درخواست معتبر نیست.');
            header('Location: /admin/api-tokens');
            exit;
        }

        $tokenId = filter_var(
            $_POST['token_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = $_POST['name'] ?? '';
        $expiryInput = $_POST['expires_at'] ?? '';

        if (
            $tokenId === false
            || $tokenId <= 0
            || !is_string($name)
            || !is_string($expiryInput)
        ) {
            Session::flash(
                'error',
                'اطلاعات ارسال شده معتبر نیست.'
            );

            header('Location: /admin/api-tokens');
            exit;
        }

        try {
            $expiresAt = null;

            if (trim($expiryInput) !== '') {
                $expiresAt = DateTimeImmutable::createFromFormat(
                    '!Y-m-d\TH:i',
                    $expiryInput
                );

                $dateErrors = DateTimeImmutable::getLastErrors();

                if (
                    $expiresAt === false
                    || (
                        $dateErrors !== false
                        && (
                            $dateErrors['warning_count'] > 0
                            || $dateErrors['error_count'] > 0
                        )
                    )
                ) {
                    throw new InvalidArgumentException(
                        'تاریخ انقضا معتبر نیست.'
                    );
                }
            }

            $newToken = $this->apiTokenModel->replace(
                $tokenId,
                $adminId,
                $name,
                $expiresAt
            );

            header(
                'Cache-Control: no-store, no-cache, must-revalidate, max-age=0'
            );
            header('Pragma: no-cache');

            $this->renderIndex($newToken);
        } catch (InvalidArgumentException $exception) {
            Session::flash('error', $exception->getMessage());
            header('Location: /admin/api-tokens');
            exit;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            Session::flash(
                'error',
                'هنگام جایگزینی توکن خطایی رخ داد.'
            );

            header('Location: /admin/api-tokens');
            exit;
        } catch (Throwable $exception) {
            error_log($exception->getMessage());

            Session::flash(
                'error',
                'خطای غیرمنتظره‌ای رخ داد.'
            );

            header('Location: /admin/api-tokens');
            exit;
        }
    }

    /**
     * رندر صفحه مدیریت توکن‌ها.
     *
     * @param array|null $newToken توکن تازه ایجادشده، در صورت وجود
     * @return void
     */
    private function renderIndex(?array $newToken = null): void
    {
        $adminId = (int) Session::get('admin_id', 0);

        $page = filter_var(
            $_GET['page'] ?? 1,
            FILTER_VALIDATE_INT
        );

        $page = ($page !== false && $page > 0) ? $page : 1;

        $total = $this->apiTokenModel->countByAdmin($adminId);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));

        $page = min($page, $totalPages);

        $tokens = $this->apiTokenModel->paginateByAdmin(
            $adminId,
            $page,
            self::PER_PAGE
        );

        View::render(
            'admin/api-tokens/index',
            [
                'adminName' => Session::get('admin_name', 'مدیر'),
                'tokens' => $tokens,
                'newToken' => $newToken,
                'currentPage' => $page,
                'perPage' => self::PER_PAGE,
                'total' => $total,
                'totalPages' => $totalPages,
                'csrfToken' => Csrf::token(),
            ],
            'admin'
        );
    }
}
