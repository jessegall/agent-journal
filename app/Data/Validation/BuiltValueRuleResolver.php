<?php

declare(strict_types=1);

namespace App\Data\Validation;

use Illuminate\Support\Arr;
use Spatie\LaravelData\Resolvers\DataValidationRulesResolver;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\DataRules;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Spatie's rules for a value, except that a nested value or list item which is already a built value of its class is
 * taken as it is: it was validated where it was read, so a value built from other values validates only its own fields.
 */
final class BuiltValueRuleResolver extends DataValidationRulesResolver
{
    /**
     * @param  array<array-key, mixed>  $fullPayload
     * @return array<string, mixed>
     */
    public function execute(string $class, array $fullPayload, ValidationPath $path, DataRules $dataRules): array
    {
        if ($this->isBuiltNestedValue($path, $class, $fullPayload)) {
            return $dataRules->rules;
        }

        return parent::execute($class, $fullPayload, $path, $dataRules);
    }

    /**
     * @param  array<array-key, mixed>  $fullPayload
     */
    protected function resolveToplevelRules(
        DataProperty $dataProperty,
        array $fullPayload,
        ValidationPath $path,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        bool $shouldBePresent = false,
    ): void {
        $value = Arr::get($fullPayload, (string) $propertyPath->get());
        $valueClass = $dataProperty->type->dataClass;

        if ($this->hasBuiltValue($valueClass, $value)) {
            return;
        }

        parent::resolveToplevelRules($dataProperty, $fullPayload, $path, $propertyPath, $dataRules, $shouldBePresent);
    }

    /**
     * @param  array<array-key, mixed>  $collectionPayload
     * @param  array<array-key, mixed>  $fullPayload
     */
    protected function resolveStaticCollectionRules(
        DataClass $itemClass,
        array $collectionPayload,
        array $fullPayload,
        ValidationPath $propertyPath,
        DataRules $dataRules,
    ): void {
        $unbuiltItems = [];

        foreach ($collectionPayload as $key => $item) {
            if (! self::isBuilt($itemClass->name, $item)) {
                $unbuiltItems[$key] = $item;
            }
        }

        parent::resolveStaticCollectionRules($itemClass, $unbuiltItems, $fullPayload, $propertyPath, $dataRules);
    }

    /**
     * Whether the value is already a built value of the class rather than input still to read.
     */
    private static function isBuilt(string $class, mixed $value): bool
    {
        return is_object($value) && $value::class === $class;
    }

    /** @param  array<array-key, mixed>  $fullPayload */
    private function isBuiltNestedValue(
        \Spatie\LaravelData\Support\Validation\ValidationPath $path,
        string $class,
        array $fullPayload,
    ): bool
    {
        return ! $path->isRoot() && self::isBuilt($class, Arr::get($fullPayload, (string) $path->get()));
    }

    /** @phpstan-assert-if-true !=null $valueClass */
    private function hasBuiltValue(string|null $valueClass, mixed $value): bool
    {
        return $valueClass !== null && self::isBuilt($valueClass, $value);
    }
}
