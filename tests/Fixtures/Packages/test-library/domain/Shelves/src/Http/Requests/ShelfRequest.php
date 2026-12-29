<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What every request about shelves is based on.
 */
#[Scoped]
abstract class ShelfRequest extends FormRequest {}
