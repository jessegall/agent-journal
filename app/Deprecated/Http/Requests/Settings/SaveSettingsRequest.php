<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Settings;

use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use App\Deprecated\Http\Requests\Settings\ResourceLimitForm;

/**
 * One group's settings sent from the settings page: the owner, the group, the revision they were read at, and each
 * setting's new value by its key.
 *
 * @deprecated
 */
#[Scoped]
final class SaveSettingsRequest extends FormRequest
{
    private const array RESERVED = [
        'owner',
        'group',
        'revision',
    ];

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'owner' => [
                'required',
                'string',
                'max:64',
            ],
            'revision' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(ResourceLimitForm $limits): array
    {
        return [fn (Validator $validation) => $limits->validate($this, $validation)];
    }

    public function owner(): string
    {
        return $this->string('owner')->toString();
    }

    public function expectedRevision(): int
    {
        return $this->integer('revision');
    }

    /**
     * The new values by setting key, as the page sent them.
     *
     * @return array<array-key, mixed>
     */
    public function values(): array
    {
        return array_diff_key($this->except(self::RESERVED), ['_token' => true]);
    }
}
