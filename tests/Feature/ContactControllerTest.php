<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\ContactController;
use App\Core\Csrf;
use App\Core\Session;
use App\Models\Message;
use App\Services\MailService;
use App\Validators\ContactValidator;
use PHPUnit\Framework\TestCase;

/**
 * تست قابلیت‌های کنترلر فرم تماس.
 */
class ContactControllerTest extends TestCase
{
    /**
     * آماده‌سازی محیط تست قبل از هر آزمون.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Session::start();

        $_SESSION = [];
		
        $_POST = [];
		
        $_SERVER['REQUEST_METHOD'] = 'POST';

        http_response_code(200);
    }

    /**
     * پاک‌سازی محیط تست پس از هر آزمون.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $_POST = [];
        $_SESSION = [];

        unset($_SERVER['REQUEST_METHOD']);

        http_response_code(200);

        parent::tearDown();
    }

    /**
     * ساخت کنترلر با وابستگی‌های آزمایشی.
     *
     * @param Message $messageModel مدل پیام‌ها
     * @param MailService $mailService سرویس ایمیل
     * @return ContactController کنترلر آماده تست
     */
    private function createController(
        Message $messageModel,
        MailService $mailService
    ): ContactController {
        return new ContactController(
            new ContactValidator(),
            $messageModel,
            $mailService
        );
    }

    /**
     * افزودن توکن CSRF معتبر به اطلاعات فرم.
     *
     * @return void
     */
    private function addCsrfToken(): void
    {
        $_POST['_token'] = Csrf::token();
    }

    /**
     * بررسی نمایش صحیح فرم تماس.
     *
     * @return void
     */
    public function testIndexDisplaysContactForm(): void
    {
        $messageModel = $this->createStub(Message::class);
        $mailService = $this->createStub(MailService::class);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        ob_start();

        try {
            $controller->index();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertIsString($output);
        $this->assertStringContainsString('تماس با ما', $output);
    }

    /**
     * بررسی رد کردن اطلاعات نامعتبر فرم.
     *
     * @return void
     */
    public function testStoreRejectsInvalidData(): void
    {
        $_POST = [
            'name' => '',
            'email' => 'invalid-email',
            'subject' => '',
            'message' => '',
        ];

        $this->addCsrfToken();

        $messageModel = $this->createStub(Message::class);
        $mailService = $this->createStub(MailService::class);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        ob_start();

        try {
            $controller->store();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(422, http_response_code());

        $this->assertStringContainsString(
            'وارد کردن نام الزامی است.',
            $output
        );

        $this->assertStringContainsString(
            'فرمت ایمیل معتبر نیست.',
            $output
        );
    }

    /**
     * بررسی ثبت موفق پیام و فراخوانی سرویس ایمیل.
     *
     * @return void
     */
    public function testStoreAcceptsValidData(): void
    {
        $_POST = [
            'name' => 'Ali Rezaei',
            'email' => 'ali@example.com',
            'subject' => 'درخواست همکاری',
            'message' => 'این یک پیام آزمایشی است.',
        ];

        $this->addCsrfToken();

        $messageModel = $this->createMock(Message::class);

        $messageModel
            ->expects($this->once())
            ->method('create')
            ->with(
                'Ali Rezaei',
                'ali@example.com',
                'درخواست همکاری',
                'این یک پیام آزمایشی است.'
            )
            ->willReturn(1);

        $mailService = $this->createMock(MailService::class);

        $mailService
            ->expects($this->once())
            ->method('sendAdminNotification')
            ->with(
                1,
                'Ali Rezaei',
                'ali@example.com',
                'درخواست همکاری',
                'این یک پیام آزمایشی است.'
            )
            ->willReturn(true);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        $controller->store();

        $this->assertSame(303, http_response_code());

        $this->assertSame(
            'پیام شما با موفقیت ثبت شد.',
            Session::getFlash('success')
        );
    }

    /**
     * بررسی ثبت پیام حتی در صورت ناموفق بودن ارسال ایمیل.
     *
     * @return void
     */
    public function testStoreSucceedsWhenEmailFails(): void
    {
        $_POST = [
            'name' => 'Ali Rezaei',
            'email' => 'ali@example.com',
            'subject' => 'درخواست همکاری',
            'message' => 'این یک پیام آزمایشی است.',
        ];

        $this->addCsrfToken();

        $messageModel = $this->createMock(Message::class);

        $messageModel
            ->expects($this->once())
            ->method('create')
            ->willReturn(2);

        $mailService = $this->createMock(MailService::class);

        $mailService
            ->expects($this->once())
            ->method('sendAdminNotification')
            ->willReturn(false);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        $controller->store();

        $this->assertSame(303, http_response_code());

        $this->assertSame(
            'پیام شما با موفقیت ثبت شد.',
            Session::getFlash('success')
        );
    }

    /**
     * بررسی رد درخواست دارای توکن CSRF نامعتبر.
     *
     * @return void
     */
    public function testStoreRejectsInvalidCsrfToken(): void
    {
        $_POST['_token'] = 'invalid-token';

        $messageModel = $this->createStub(Message::class);
        $mailService = $this->createStub(MailService::class);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        ob_start();

        try {
            $controller->store();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(419, http_response_code());

        $this->assertStringContainsString(
            'درخواست نامعتبر است',
            $output
        );
    }

    /**
     * بررسی جلوگیری از اجرای متد با درخواست غیر POST.
     *
     * @return void
     */
    public function testStoreRejectsNonPostRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $messageModel = $this->createStub(Message::class);
        $mailService = $this->createStub(MailService::class);

        $controller = $this->createController(
            $messageModel,
            $mailService
        );

        ob_start();

        try {
            $controller->store();
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(405, http_response_code());

        $this->assertStringContainsString(
            'متد درخواست مجاز نیست!',
            $output
        );
    }
}
