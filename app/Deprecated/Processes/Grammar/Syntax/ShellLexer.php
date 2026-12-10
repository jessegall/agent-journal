<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Grammar\Dtos\TreeDiagnostic;
use App\Deprecated\Processes\Grammar\Exceptions\ShellLineUnreadable;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Processes\Grammar\Syntax\LexerScan;
use App\Deprecated\Processes\Grammar\Syntax\LexedLine;

/**
 * Splits one shell line into tokens without running anything. Quoting is decided here:
 * a quoted separator is data, an escaped $ is literal, single quotes expand nothing. Here-document bodies are read
 * after the line that names them, in order. Each call starts a fresh cursor.
 *
 * @deprecated
 */
final readonly class ShellLexer
{
    public function __construct(private LexerScan $scan) {}

    public function lex(string $source, ShellDialect $dialect): LexedLine
    {
        if ($this->exceedsSourceSizeLimit($source)) {
            return $this->sourceLimitExceeded();
        }

        try {
            return new LexedLine(ParseOutcome::Complete, $this->scan->tokens($source, $dialect));
        } catch (ShellLineUnreadable $unreadable) {
            return $this->unreadableLine($unreadable);
        }
    }

    private function sourceLimitExceeded(): LexedLine
    {
        $tooLong = ShellLineUnreadable::pastLimit(AnalysisLimit::SourceBytes, AnalysisLimit::SourceBytes->value);

        $diagnostic = TreeDiagnostic::at($tooLong->position, $tooLong->reason);

        return new LexedLine(
            ParseOutcome::LimitExceeded,
            [],
            $diagnostic,
        );
    }

    private function unreadableLine(ShellLineUnreadable $unreadable): LexedLine
    {
        $outcome = $unreadable->isLimit ? ParseOutcome::LimitExceeded : ParseOutcome::Invalid;
        $diagnostic = TreeDiagnostic::at($unreadable->position, $unreadable->reason);

        return new LexedLine(
            $outcome,
            [],
            $diagnostic,
        );
    }

    private function exceedsSourceSizeLimit(string $source): bool
    {
        return (bool) (AnalysisLimit::SourceBytes->isPassedBy(strlen($source)));
    }
}
