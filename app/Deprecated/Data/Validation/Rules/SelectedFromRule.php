<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a value that is not the named field of one item of the sibling list.
 *
 * @deprecated
 */
final class SelectedFromRule implements DataAwareRule, ValidationRule
{
    /**
     * @var array<array-key, mixed>
     */
    private array $data = [];

    public function __construct(private readonly string $list, private readonly string $field) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isChoice($value)) {
            return;
        }

        $fail("The :attribute must be one of the {$this->list}.");
    }

    private function isChoice(mixed $value): bool
    {
        $items = data_get($this->data, $this->list);

        if (! $this->isItemsArray($items)) {
            return false;
        }

        $choices = array_map($this->choiceOf(...), array_values($items));

        return in_array($value, $choices, true);
    }

    private function choiceOf(mixed $item): mixed
    {
        return data_get($item, $this->field);
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $items */
    private function isItemsArray(mixed $items): bool
    {
        return is_array($items);
    }
}
