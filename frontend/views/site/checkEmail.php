<?php

declare(strict_types=1);

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var bool $verification */

$this->title = 'Check your email';
$this->params['breadcrumbs'][] = $this->title;
$retryRoute = $verification ? 'site/resend-verification-email' : 'site/request-password-reset';
?>
<div class="row justify-content-center py-5">
    <div class="col-md-8 col-lg-6">
        <h1 class="h3 fw-bold"><?= Html::encode($this->title) ?></h1>
        <?php if ($verification): ?>
            <p>If this address belongs to an unverified account, look for an email with a verification link.</p>
        <?php else: ?>
            <p>If this address belongs to an active account, look for an email with a password reset link.</p>
        <?php endif ?>
        <p>
            Allow a few minutes for delivery and check your spam folder.
            If nothing arrives, <?= Html::a('try again', [$retryRoute]) ?> and check the spelling of your email address.
        </p>
        <?php if ($verification): ?>
            <p>Already verified? <?= Html::a('Sign in', ['site/login']) ?>
                or <?= Html::a('reset your password', ['site/request-password-reset']) ?>.</p>
        <?php else: ?>
            <p>Still need to verify your account?
                <?= Html::a('Request a verification email', ['site/resend-verification-email']) ?>.</p>
            <p>Remember your password? <?= Html::a('Sign in', ['site/login']) ?>.</p>
        <?php endif ?>
    </div>
</div>
