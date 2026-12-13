<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Enums\Join;
use Override;

/**
 * Commands separated by ;, & or newlines.
 */
final class CommandListNode extends JournalDto implements Node
{
    public function __construct(
        public readonly NodeSequence $items,
    ) {}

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

    /**
     * Whether the list holds no command at all.
     */
    public function isEmpty(): bool
    {
        return $this->items->nodes === [];
    }
}
