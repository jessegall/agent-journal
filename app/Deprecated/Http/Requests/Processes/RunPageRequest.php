<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Processes;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The run a run page or its stop action names by its address.
 *
 * @deprecated
 */
#[Scoped]
final class RunPageRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function runId(): string
    {
        return (string) $this->route('run');
    }
}
