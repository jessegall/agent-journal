<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Http\Requests;

use Acme\TestLibrary\Shelves\Http\Requests\TestLibraryRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the list of loans.
 */
#[Scoped]
final class LoansIndexRequest extends TestLibraryRequest {}
