<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Enums\Join;
use Override;

/**
 * Commands joined by | or |&, negated by a ! before them.
 */
final class PipelineNode extends JournalDto implements Node
{
    public function __construct(
        public readonly NodeSequence $items,
        public readonly bool $isNegated,
    ) {}

    /**
     * The node of commands joined by pipes; a single command with no ! before it stands as itself.
     */
    public static function of(NodeSequence $items, bool $isNegated): Node
    {
        $isPlainCommand = $items->hasOneNode() && ! $isNegated;

        if ($isPlainCommand) {
            return $items->first();
        }

        return new self($items, $isNegated);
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
