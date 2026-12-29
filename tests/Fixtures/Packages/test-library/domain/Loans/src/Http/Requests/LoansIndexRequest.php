<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the list of loans.
 */
#[Scoped]
final class LoansIndexRequest extends LoanRequest {}
