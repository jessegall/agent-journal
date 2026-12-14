<?php
namespace App\Services;
use Acme\Mailkit\Transport;
use App\Contracts\Mailer;
final class SmtpMailer implements Mailer { public function __construct(private Transport $transport) {} }
