<?php

declare(strict_types=1);

namespace App\Http\Requests\Hooks;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The text one authenticated terminal watcher observed.
 */
final class NarrationRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['text' => [
            'required',
            'string',
            'max:16384',
        ]];
    }

    public function text(): string
    {
        return $this->string('text')->toString();
    }
}
