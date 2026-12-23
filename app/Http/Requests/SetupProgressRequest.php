<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class SetupProgressRequest extends FormRequest {}
