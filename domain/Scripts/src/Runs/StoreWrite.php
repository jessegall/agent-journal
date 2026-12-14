<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Keywords\SetKeyword;
use Override;

/**
 * A value a run gave a store, by the name the script calls the store, which is kept when the run ends.
 */
final readonly class StoreWrite implements StoreEdit
{
    public function __construct(public string $name, public mixed $value) {}

    #[Override]
    public function storeName(): string
    {
        return $this->name;
    }

    #[Override]
    public function valuesAfter(array $current, array $starts): array
    {
        return [
            ...$current,
            $this->name => $this->value,
        ];
    }

    #[Override]
    public function changeOf(KeptValue $kept, mixed $read): StoreChange
    {
        return new StoreChange($kept->store->name, $this->value, $read, $kept->store->startValue(), false);
    }

    #[Override]
    public function action(): string
    {
        return implode(' ', [SetKeyword::words(), $this->name]);
    }
}
