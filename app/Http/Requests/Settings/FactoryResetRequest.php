<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's factory reset from Settings, with the confirmation sentence as the owner typed it.
 */
#[Scoped]
final class FactoryResetRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'confirmation' => [
                'required',
                'string',
                'max:200',
            ],
        ];
    }

    public function typedConfirmation(): string
    {
        return $this->string('confirmation')->toString();
    }
}
