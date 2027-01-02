<?php

declare(strict_types=1);

namespace frontend\tests\Functional;

use common\fixtures\UserFixture;
use frontend\tests\Support\FunctionalTester;
use yii\base\Event;
use yii\helpers\Url;
use yii\mail\BaseMailer;
use yii\mail\MailEvent;

final class RequestPasswordResetCest
{
    protected string $formId = '#request-password-reset-form';

    public function _fixtures(): array
    {
        return [
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php',
            ],
        ];
    }

    public function _before(FunctionalTester $I): void
    {
        $I->amOnRoute('/site/request-password-reset');
    }

    protected function formParams(string $email): array
    {
        return [
            'PasswordResetRequestForm[email]' => $email,
        ];
    }

    public function checkEmptyField(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams(''));
        $I->seeValidationError('Email cannot be blank.');
    }

    public function checkWrongEmailFormat(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('abcd.com'));
        $I->seeValidationError('Email is not a valid email address.');
    }

    public function checkUnknownEmail(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('wrong@email.com'));
        $I->dontSeeEmailIsSent();
        $I->dontSee('There is no user with this email address.');
        $this->seeConfirmation($I);
    }

    public function checkInactiveUserEmail(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('test@mail.com'));
        $I->dontSeeEmailIsSent();
        $this->seeConfirmation($I);
    }

    public function checkSendSuccessfully(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('test2@mail.com'));
        $I->seeEmailIsSent();
        $this->seeConfirmation($I);
    }

    public function checkDeletedAccount(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('nicolas.dianna@hotmail.com'));
        $I->dontSeeEmailIsSent();
        $this->seeConfirmation($I);
    }

    public function checkDeliveryFailure(FunctionalTester $I): void
    {
        $handler = static function (MailEvent $event): void {
            $event->isValid = false;
        };
        Event::on(BaseMailer::class, BaseMailer::EVENT_BEFORE_SEND, $handler);
        try {
            $I->submitForm($this->formId, $this->formParams('test2@mail.com'));
        } finally {
            Event::off(BaseMailer::class, BaseMailer::EVENT_BEFORE_SEND, $handler);
        }

        $I->dontSeeEmailIsSent();
        $this->seeConfirmation($I);
    }

    private function seeConfirmation(FunctionalTester $I): void
    {
        $I->seeCurrentUrlEquals(Url::to(['site/check-email']));
        $I->see('Check your email', 'h1');
        $I->see('active account, look for an email with a password reset link.');
        $I->see('spam folder');
        $I->seeLink('Sign in', Url::to(['site/login']));
        $I->seeLink('Request a verification email');
        $I->click('try again');
        $I->seeElement($this->formId);
    }
}
