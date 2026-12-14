<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing;

use App\Engine\Shell\Parsing\Dtos\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Grammar\ShellParser;
use App\Engine\Shell\Parsing\Lexing\ShellLexer;
use PhpOption\None;
use PhpOption\Option;

/**
 * Reads a shell line into its segments: it lexes the line, parses the tokens and lists the segments of the tree.
 */
final readonly class ShellLineReader
{
    public function __construct(
        private ShellLexer $lexer,
        private ShellParser $parser,
    ) {}

    /**
     * The line read into its segments, or with no segment and the reason when it could not be read whole.
     */
    public function read(string $line, ShellDialect $dialect): ShellLine
    {
        try {
            return $this->readWhole($line, $dialect);
        } catch (LineRefused $refused) {
            $diagnostic = Option::fromValue($refused->diagnostic());

            return ShellLine::from([
                'source' => $line,
                'dialect' => $dialect,
                'outcome' => $refused->outcome,
                'segments' => [],
                'diagnostic' => $diagnostic,
            ]);
        }
    }

    /**
     * Whether the line is one command and nothing more: no second one behind an operator, a pipe or on its own line.
     */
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

        $compoundRedirects = $tree->compoundRedirects();

        return ShellLine::from([
            'source' => $line,
            'dialect' => $dialect,
            'outcome' => $outcome,
            'segments' => $segments,
            'diagnostic' => None::create(),
            'compoundRedirects' => $compoundRedirects,
        ]);
    }
}
