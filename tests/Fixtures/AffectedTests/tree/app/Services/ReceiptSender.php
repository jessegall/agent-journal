<?php
namespace App\Services;
use Illuminate\Container\Attributes\Config;
final class ReceiptSender { public function __construct(#[Config('mail.from')] private string $from) {} }
