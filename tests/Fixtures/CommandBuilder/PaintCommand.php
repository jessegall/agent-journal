<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandBuilder;

use App\Engine\Bus\Command;

/**
 * A command that takes a colour, for the builder to fill from a sent value.
 */
final readonly class PaintCommand extends Command
{
    public function __construct(public string $wallId, public PaintColour $colour) {}
}
