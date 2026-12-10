<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use App\Deprecated\Processes\Enums\Tone;
use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Enums\StateMark;

/**
 * A short state word in its tone, such as Running or Failed.
 *
 * @deprecated
 */
final readonly class StateLabel implements DockElement
{
    public function __construct(
        public string $key,
        public string $text,
        public Tone $tone,
        public StateMark|null $mark = null,
    ) {
        ElementKey::assertGiven($key, ElementType::StateLabel);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::StateLabel;
    }

    public function children(): array
    {
        return [];
    }
}
