<?php
namespace App\Listeners;
use App\Events\InvoicePaid;
final class SendReceipt { public function handle(InvoicePaid $event): void {} }
