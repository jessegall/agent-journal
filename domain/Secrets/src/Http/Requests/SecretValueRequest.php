<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class SecretValueRequest extends FormRequest {}
