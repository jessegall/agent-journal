<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What the owner chose for new agents on one account: whether it is the default, and its model and effort.
 */
final class SetStartDefaultsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'isDefault' => [
                'required',
                'boolean',
            ],
            'model' => [
                'nullable',
                'string',
                'max:120',
            ],
            'effort' => [
                'nullable',
                'string',
                'max:32',
            ],
        ];
    }

    public function accountId(): string
    {
        return (string) $this->route('account');
    }

    public function isDefault(): bool
    {
        return $this->boolean('isDefault');
    }

    /**
     * The model new agents on the account run; none keeps the driver's own.
     */
    public function model(): string|null
    {
        if ($this->filled('model')) {
            return $this->string('model')->value();
        }

        return null;
    }

    /**
     * The effort new agents on the account run; none keeps the driver's own.
     */
    public function effort(): string|null
    {
        if ($this->filled('effort')) {
            return $this->string('effort')->value();
        }

        return null;
    }
}
