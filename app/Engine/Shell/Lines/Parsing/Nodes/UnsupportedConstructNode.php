<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Parsing\Nodes;

use App\Engine\Shell\Lines\Enums\Join;
use App\Engine\Shell\Lines\Enums\UnsupportedConstructType;
use App\Engine\Shell\Lines\SourceSpan;
use Spatie\LaravelData\Dto;

/**
 * A construct the journal does not split, such as a loop or a conditional; it makes the line unsupported.
 */
final class UnsupportedConstructNode extends Dto implements Node
{
    public function __construct(
        public readonly UnsupportedConstructType $type,
        public readonly SourceSpan $span,
    ) {}

    public function segments(Join $after): array
    {
        return [];
    }

    public function isSupported(): bool
    {
        return false;
    }
}
