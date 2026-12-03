<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;

/**
 * A form request whose rules are its Spatie value's own: a request names the value class, the form is checked against
 * that class's rules so a refusal comes back to the page field by field, and toData() reads the value from the
 * checked form.
 *
 * @template TData of Data|Dto
 */
abstract class DataFormRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    final public function rules(): array
    {
        return $this->dataClass()::getValidationRules($this->all());
    }

    /**
     * @return TData
     */
    final public function toData(): BaseData
    {
        $sent = array_filter($this->validated(), $this->isSent(...));

        return $this->dataClass()::from($sent);
    }

    /**
     * Whether a field carries a value: a field sent as null is read as left out, so the value's default stands.
     */
    private function isSent(mixed $value): bool
    {
        return $value !== null;
    }

    /**
     * The value class the form fills.
     *
     * @return class-string<TData>
     */
    abstract protected function dataClass(): string;
}
