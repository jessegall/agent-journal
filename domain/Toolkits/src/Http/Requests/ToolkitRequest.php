<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class ToolkitRequest extends FormRequest {}
