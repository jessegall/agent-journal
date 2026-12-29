<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What every request about loans is based on.
 */
#[Scoped]
abstract class LoanRequest extends FormRequest {}
