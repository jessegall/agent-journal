<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Grammar\ShellParser;
use App\Engine\Shell\Parsing\Lexing\ShellLexer;
use Override;

/**
 * Reads a shell line into its segments: it lexes the line, parses the tokens and lists the segments of the tree.
 */
final readonly class ShellLineReader implements Contracts\ShellLineReader
{
    public function __construct(
        private ShellLexer $lexer,
        private ShellParser $parser,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $line, ShellDialect $dialect): ShellLine
    {
        try {
            return $this->readWhole($line, $dialect);
        } catch (LineRefused $refused) {
            $diagnostic = Option::fromValue($refused->diagnostic());

            return new ShellLine($line, $dialect, $refused->outcome, [], $diagnostic);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSingleCommand(string $line): bool
    {
        $command = trim($line);
        $read = $this->read($command, ShellDialect::Bash);
        $texts = array_map($read->textOf(...), $read->segments);

        return $read->outcome->is(LineOutcome::Complete) && $texts === [$command];
    }

    /**
     * The line read into its segments, refused when it cannot be.
     */
    private function readWhole(string $line, ShellDialect $dialect): ShellLine
    {
        $lexed = $this->lexer->lex($line, $dialect);
        $tree = $this->parser->parse($lexed);
        $segments = $tree->segments(Join::End);
        $segmentCount = count($segments);

        if (ShellLimit::Segments->isPassedBy($segmentCount)) {
            throw LineRefused::pastLimit(ShellLimit::Segments, 0);
        }

        $outcome = $tree->isSupported() ? LineOutcome::Complete : LineOutcome::Unsupported;

        return new ShellLine(
            source: $line,
            dialect: $dialect,
            outcome: $outcome,
            segments: $segments,
            diagnostic: new None(),
            compoundRedirects: $tree->compoundRedirects(),
        );
    }
}
