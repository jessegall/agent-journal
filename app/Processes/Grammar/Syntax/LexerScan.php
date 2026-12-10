<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Syntax;

use App\Bus\Contracts\Pipe;
use App\Bus\Contracts\PipelineRunner;
use App\Bus\Pipelines\Support\Step;
use App\Processes\Enums\ShellDialect;
use App\Processes\Grammar\Pipes\Lexing\ReadHereDocumentBody;
use App\Processes\Grammar\Pipes\Lexing\ReadLexerComment;
use App\Processes\Grammar\Pipes\Lexing\ReadLexerNewline;
use App\Processes\Grammar\Pipes\Lexing\ReadOperatorOrWord;
use App\Processes\Grammar\Pipes\Lexing\SkipLexerSpace;
use App\Processes\Grammar\Pipes\Lexing\SkipLineContinuation;
use App\Processes\Grammar\Pipes\Lexing\ValidateLexerBudget;

/**
 * Scans one source in token order, then reads any here-document bodies waiting at the end.
 *
 * @deprecated
 */
final readonly class LexerScan
{
    public function __construct(private PipelineRunner $runner) {}

    /**
     * @return list<Token>
     */
    public function tokens(string $source, ShellDialect $dialect): array
    {
        return $this->runner->runSteps(
            [
                Step::repeated(
                    [ValidateLexerBudget::class, Step::resolvedBy(self::nextPipe(...))],
                    while: fn (LexerCursor $cursor) => $cursor->hasBytes(),
                ),
                ReadHereDocumentBody::class,
            ],
            new LexerCursor($source, $dialect, new TimeBudget()),
            LexerCursor::class,
        )->tokens();
    }

    /**
     * @return class-string<Pipe>
     */
    private static function nextPipe(LexerCursor $cursor): string
    {
        return match ($cursor->current()) {
            ' ', "\t" => SkipLexerSpace::class,
            '\\' => $cursor->at($cursor->position + 1) === "\n"
                ? SkipLineContinuation::class
                : ReadOperatorOrWord::class,
            "\n" => ReadLexerNewline::class,
            '#' => ReadLexerComment::class,
            default => ReadOperatorOrWord::class,
        };
    }
}
