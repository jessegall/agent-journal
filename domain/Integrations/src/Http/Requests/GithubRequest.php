<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class GithubRequest extends FormRequest {}
