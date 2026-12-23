<?php

declare(strict_types=1);

namespace Domain\Autofill\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class DraftRequest extends FormRequest {}
