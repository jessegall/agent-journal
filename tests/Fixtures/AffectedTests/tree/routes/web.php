<?php
use App\Http\InvoiceController;
Route::get("/invoices", [InvoiceController::class, "index"])->name("invoices.index");
