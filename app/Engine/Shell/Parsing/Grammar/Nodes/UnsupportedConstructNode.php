<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;
use Override;

/**
 * A construct the journal does not split, such as a loop or a conditional; it makes the line unsupported.
 */
final class UnsupportedConstructNode extends JournalDto implements Node
{
    public function __construct(
        public readonly UnsupportedConstructType $type,
        public readonly SourceSpan $span,
    ) {}

    #[Override]
    public function segments(Join $after): array
    {
        return [];
    }

    #[Override]
    public function compoundRedirects(): array
    {
        return [];
    }

    #[Override]
    public function isSupported(): bool
    {
        return false;
    }
}
