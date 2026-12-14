<?php
namespace App\Providers;
final class AppServiceProvider { public function register($app): void { $app->bind(\App\Contracts\Mailer::class, \App\Services\SmtpMailer::class); } }
