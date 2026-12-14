<?php
namespace Tests\Unit;
use App\Services\ReceiptSender;
final class ReceiptSenderTest { public function test_from(): void { new ReceiptSender('a'); } }
