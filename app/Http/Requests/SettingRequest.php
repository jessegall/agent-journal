<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The request that changes one setting, named by its key in the address, to the value it sends.
 */
final class SettingRequest extends FormRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'value' => [
                'present',
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    /**
     * The key of the setting the address names.
     */
    public function key(): string
    {
        return (string) $this->route('setting');
    }

    /**
     * The value as written; its setting's type reads it.
     */
    public function value(): string
    {
        return $this->string('value')->toString();
    }
}
