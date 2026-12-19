<?php

declare(strict_types=1);

namespace frontend\tests\Functional;

use common\fixtures\UserFixture;
use common\models\User;
use frontend\tests\Support\FunctionalTester;
use RuntimeException;
use yii\base\Event;
use yii\helpers\Url;
use yii\mail\BaseMailer;
use yii\mail\MailEvent;

final class ResendVerificationEmailCest
{
    protected string $formId = '#resend-verification-email-form';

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
        $I->amOnRoute('/site/resend-verification-email');
    }

    protected function formParams(string $email): array
    {
        return [
            'ResendVerificationEmailForm[email]' => $email,
        ];
    }

    public function checkPage(FunctionalTester $I): void
    {
        $I->see('Resend verification email', 'h1');
        $I->see('Enter the email address you used to sign up.');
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

    public function checkWrongEmail(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('wrong@email.com'));
        $I->dontSeeEmailIsSent();
        $I->dontSee('There is no user with this email address.');
        $this->seeConfirmation($I);
    }

    public function checkAlreadyVerifiedEmail(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('test2@mail.com'));
        $I->dontSeeEmailIsSent();
        $I->dontSee('There is no user with this email address.');
        $this->seeConfirmation($I);
    }

    public function checkSendSuccessfully(FunctionalTester $I): void
    {
        $I->submitForm($this->formId, $this->formParams('test@mail.com'));
        $I->seeEmailIsSent();
        $I->seeRecord(
            User::class, 
            [
                'email' => 'test@mail.com',
                'username' => 'test.test',
                'status' => User::STATUS_INACTIVE,
            ],
        );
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
            throw new RuntimeException('Delivery failed.');
        };
        Event::on(BaseMailer::class, BaseMailer::EVENT_BEFORE_SEND, $handler);
        try {
            $I->submitForm($this->formId, $this->formParams('test@mail.com'));
        } finally {
            Event::off(BaseMailer::class, BaseMailer::EVENT_BEFORE_SEND, $handler);
        }

        $I->dontSeeEmailIsSent();
        $this->seeConfirmation($I);
    }

    private function seeConfirmation(FunctionalTester $I): void
    {
        $I->seeCurrentUrlEquals(Url::to(['site/check-email', 'verification' => 1]));
        $I->see('Check your email', 'h1');
        $I->see('unverified account, look for an email with a verification link.');
        $I->see('spam folder');
        $I->seeLink('Sign in', Url::to(['site/login']));
        $I->seeLink('reset your password');
        $I->click('try again');
        $I->seeElement($this->formId);
    }
}
