<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Data\MachineReadingData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An authenticated worker's current reading of its machine.
 */
#[Scoped]
final class ReportMachineRequest extends FormRequest
{
    /**
     * The machine identifier and the reading it presents.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'machine' => ['required', 'ulid'],
            'reading' => ['required', 'array'],
            'wait' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The machine making the request.
     */
    public function machineId(): string
    {
        return $this->string('machine')->toString();
    }

    /**
     * The reported facts, checked before any record changes.
     */
    public function reading(): MachineReadingData
    {
        return MachineReadingData::validateAndCreate($this->array('reading'));
    }
}
