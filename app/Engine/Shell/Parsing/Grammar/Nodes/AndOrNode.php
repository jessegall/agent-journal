<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Enums\Join;
use Override;

/**
 * Pipelines joined by && and ||.
 */
final class AndOrNode extends JournalDto implements Node
{
    public function __construct(
        public readonly NodeSequence $items,
    ) {}

    /**
     * The node of pipelines joined by && and ||; a single pipeline stands as itself.
     */
    public static function of(NodeSequence $items): Node
    {
        if ($items->hasOneNode()) {
            return $items->first();
        }

        return new self($items);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function segments(Join $after): array
    {
        return $this->items->segments($after);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compoundRedirects(): array
    {
        return $this->items->compoundRedirects();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSupported(): bool
    {
        return $this->items->isSupported();
    }
}
