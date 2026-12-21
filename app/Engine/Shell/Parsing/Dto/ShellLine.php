<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;

/**
 * A shell line as the journal read it: how far it could be read and the segments it is made of, in order.
 */
final class ShellLine extends JournalDto
{
    /**
     * @param  string  $source
     * @param  ShellDialect  $dialect
     * @param  LineOutcome  $outcome
     * @param  list<CommandSegment>  $segments
     * @param  Option<Diagnostic>  $diagnostic
     * @param  list<Redirect>  $compoundRedirects  the redirects of its subshells and groups
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly LineOutcome $outcome,
        public readonly array $segments,
        public readonly Option $diagnostic,
        public readonly array $compoundRedirects = [],
    ) {}

    /**
     * The text of the line a segment covers.
     */
    public function textOf(CommandSegment $segment): string
    {
        return $segment->span->slice($this->source);
    }

    /**
     * Whether the line itself defines a function of that name, such as wait_for() { ... }.
     */
    public function definesFunction(string $name): bool
    {
        $quoted = preg_quote($name, '/');

        return preg_match("/(?<![\\w.\\/-]){$quoted}\\s*\\(\\s*\\)/", $this->source) === 1;
    }
}
