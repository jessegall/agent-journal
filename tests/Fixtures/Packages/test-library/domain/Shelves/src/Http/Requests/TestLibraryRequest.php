<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What every request of the test library is based on.
 */
#[Scoped]
abstract class TestLibraryRequest extends FormRequest {}
