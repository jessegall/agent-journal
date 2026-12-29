<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What every request of the extension is based on.
 */
#[Scoped]
abstract class TestNoteRequest extends FormRequest {}
