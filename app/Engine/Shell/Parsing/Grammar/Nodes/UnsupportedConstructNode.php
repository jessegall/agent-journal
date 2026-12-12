<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Dtos\SourceSpan;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\UnsupportedConstructType;

/**
 * A construct the journal does not split, such as a loop or a conditional; it makes the line unsupported.
 */
final class UnsupportedConstructNode extends JournalDto implements Node
{
    public function __construct(
        public readonly UnsupportedConstructType $type,
        public readonly SourceSpan $span,
    ) {}

    public function segments(Join $after): array
    {
        return [];
    }

    public function compoundRedirects(): array
    {
        return [];
    }

    public function isSupported(): bool
    {
        return false;
    }
}
