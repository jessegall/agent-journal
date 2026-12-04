<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockPart;
use Domain\Chat\Enums\PartType;

/**
 * A longer text the journal's safe Markdown renderer turned into HTML, such as the skill a mark names, scrolling
 * within its height.
 */
final readonly class RichText implements DockPart
{
    public function __construct(public string $key, public string $html)
    {
        PartKey::assertGiven($key, PartType::RichText);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): PartType
    {
        return PartType::RichText;
    }

    public function children(): array
    {
        return [];
    }
}
