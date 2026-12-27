<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The question of the front door who sends a large form or file.
 */
#[Scoped]
final class SenderRequest extends FormRequest {}
