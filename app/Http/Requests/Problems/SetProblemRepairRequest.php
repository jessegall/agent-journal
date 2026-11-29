<?php

declare(strict_types=1);

namespace App\Http\Requests\Problems;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The console's Fix known problems myself switch: the value wanted and the setting revision the owner saw.
 */
final class SetProblemRepairRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'enabled' => [
                'required',
                'boolean',
            ],
            'revision' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function isEnabled(): bool
    {
        return $this->boolean('enabled');
    }

    public function revision(): int
    {
        return $this->integer('revision');
    }
}
