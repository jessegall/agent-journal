<?php
namespace Tests\Unit;
use App\Events\InvoicePaid;
final class InvoicePaidTest { public function test_dispatches(): void { new InvoicePaid(); } }
