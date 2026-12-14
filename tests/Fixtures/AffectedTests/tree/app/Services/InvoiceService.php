<?php
namespace App\Services;
final class InvoiceService { public function __construct(private PriceCalculator $prices) {} }
