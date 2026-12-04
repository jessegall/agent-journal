<?php

declare(strict_types=1);

namespace App\Data\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails a number below the sum of the named field over the items of the sibling list.
 */
final class AtLeastSumOfRule implements DataAwareRule, ValidationRule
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
        $amounts = array_map($this->amountOf(...), $this->items());

        if (! is_numeric($value) || $value >= array_sum($amounts)) {
            return;
        }

        $fail("The :attribute must be at least the sum of the {$this->list}' {$this->field}.");
    }

    /**
     * @return list<mixed>
     */
    private function items(): array
    {
        $items = data_get($this->data, $this->list);

        if (! is_array($items)) {
            return [];
        }

        return array_values($items);
    }

    private function amountOf(mixed $item): int|float
    {
        $amount = data_get($item, $this->field);

        if (is_numeric($amount)) {
            return $amount + 0;
        }

        return 0;
    }
}
