<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Attributes\FromEncodedHeader;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\Option;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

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
     * The value's rules, a field whose property has a default left optional: Spatie requires every property that is not
     * nullable, a default or not, and a field left out here takes its default.
     *
     * @return array<string, mixed>
     */
    final public function rules(): array
    {
        $rules = array_map($this->requiredFirst(...), $this->dataClass()::getValidationRules($this->all()));

        foreach ($this->defaultedFields() as $field) {
            $optional = array_filter(Option::fromArraysValue($rules, $field)->getOrElse([]), $this->isNotRequired(...));
            $rules[$field] = array_values($optional);
        }

        return $rules;
    }

    /**
     * The form, with each field the value reads from a header decoded beside it.
     *
     * @return array<string, mixed>
     */
    final public function validationData(): array
    {
        return $this->formWithHeaderFields();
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
     * The input names of the value's fields whose properties have a default.
     *
     * @return list<string>
     */
    private function defaultedFields(): array
    {
        $properties = $this->dataConfig()->getDataClass($this->dataClass())->properties;
        $defaulted = $properties->filter(fn (DataProperty $property) => $property->hasDefaultValue);

        return array_values($defaulted->map($this->inputNameOf(...))->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function formWithHeaderFields(): array
    {
        return [
            ...$this->all(),
            ...$this->headerFields(),
        ];
    }

    /**
     * Each field of the value marked FromEncodedHeader, decoded from its header.
     *
     * @return array<string, string>
     */
    private function headerFields(): array
    {
        $properties = $this->dataConfig()->getDataClass($this->dataClass())->properties;
        $fields = [];

        foreach ($properties as $property) {
            $header = $property->attributes->first(FromEncodedHeader::class);

            if ($this->isEncodedHeader($header)) {
                $encoded = (string) $this->header($header->header);
                $fields[$this->inputNameOf($property)] = rawurldecode($encoded);
            }
        }

        return $fields;
    }

    private function inputNameOf(DataProperty $property): string
    {
        return $property->inputMappedName ?? $property->name;
    }

    /**
     * A field's rules with required first, so a field left empty is refused as missing, not as of the wrong type.
     *
     * @param  list<mixed>  $fieldRules
     * @return list<mixed>
     */
    private function requiredFirst(array $fieldRules): array
    {
        $required = collect($fieldRules)->reject(fn (mixed $rule) => $this->isNotRequired($rule))->all();

        return [
            ...array_values($required),
            ...array_values(array_filter($fieldRules, $this->isNotRequired(...))),
        ];
    }

    private function isNotRequired(mixed $rule): bool
    {
        return $rule !== 'required';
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

    /**
     * Spatie's description of the value classes, from the container Laravel gives every form request: Symfony builds a
     * request with its own constructor, so the request takes nothing through one.
     */
    private function dataConfig(): DataConfig
    {
        return $this->container->make(DataConfig::class);
    }

    /** @phpstan-assert-if-true \App\Http\Attributes\FromEncodedHeader $header */
    private function isEncodedHeader(\App\Http\Attributes\FromEncodedHeader|null $header = null): bool
    {
        return $header instanceof FromEncodedHeader;
    }
}
