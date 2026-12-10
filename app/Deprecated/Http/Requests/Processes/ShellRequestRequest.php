<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class ShellRequestRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function requestId(): string
    {
        return (string) $this->route('request');
    }
}
