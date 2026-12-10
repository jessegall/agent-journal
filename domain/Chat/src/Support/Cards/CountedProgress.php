<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * Progress that counts done work against the known total, shown as 3 of 8.
 *
 * @deprecated
 */
final readonly class CountedProgress implements DockElement
{
    public function __construct(public string $key, public int $completed, public int $total)
    {
        ElementKey::assertGiven($key, ElementType::CountedProgress);

        if ($this->hasInvalidProgress($completed, $total)) {
            throw DockCardInvalid::progressOutOfRange($key, $completed, $total);
        }
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::CountedProgress;
    }

    public function children(): array
    {
        return [];
    }

    private function hasInvalidProgress(int $completed, int $total): bool
    {
        return $completed < 0 || $total <= 0 || $completed > $total;
    }
}
