<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Asks for branch work beside a terminal's active run.
 */
#[Scoped]
final class TakeBundleWorkRequest extends FormRequest {}
