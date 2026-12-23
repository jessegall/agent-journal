<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class AutomationTimeRequest extends FormRequest {}
