<?php
namespace App\Http;
use App\Services\InvoiceService;
final class InvoiceController { public function __construct(private InvoiceService $invoices) {} }
