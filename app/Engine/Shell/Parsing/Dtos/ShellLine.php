<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dtos;

use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * A shell line as the journal read it: how far it could be read and the segments it is made of, in order.
 */
final class ShellLine extends Dto
{
    /**
     * @param  list<CommandSegment>  $segments
     * @param  Option<Diagnostic>  $diagnostic
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly LineOutcome $outcome,
        public readonly array $segments,
        public readonly Option $diagnostic,
    ) {}

    /**
     * The text of the line a segment covers.
     */
    public function textOf(CommandSegment $segment): string
    {
        return $segment->span->slice($this->source);
    }
}
