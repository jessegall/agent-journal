<?php
namespace App\Services;
final class TaxRate { public function rate(): float { return (float) config('billing.tax.rate'); } }
