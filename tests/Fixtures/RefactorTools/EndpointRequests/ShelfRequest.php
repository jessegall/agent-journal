<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EndpointRequests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
final class ShelfRequest extends FormRequest {}
