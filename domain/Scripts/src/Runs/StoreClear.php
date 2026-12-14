<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Keywords\ClearKeyword;
use Override;

/**
 * A store a run made start at its first value again, by the name the script calls the store.
 */
final readonly class StoreClear implements StoreEdit
{
    public function __construct(public string $name) {}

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
            $this->name => $starts[$this->name] ?? null,
        ];
    }

    #[Override]
    public function changeOf(KeptValue $kept, mixed $read): StoreChange
    {
        return new StoreChange($kept->store->name, null, null, $kept->store->startValue(), true);
    }

    #[Override]
    public function action(): string
    {
        return implode(' ', [ClearKeyword::words(), $this->name]);
    }
}
