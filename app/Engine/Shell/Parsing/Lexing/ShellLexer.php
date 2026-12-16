<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Lexing\Dto\LexedSource;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\ArgumentReader;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\ArithmeticCommandReader;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\CommentReader;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\OperatorReader;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\RedirectReader;
use App\Engine\Shell\Parsing\Lexing\TokenReaders\TokenReader;
use App\Engine\Shell\Parsing\Lexing\Tokens\HereDocumentBodyToken;

/**
 * Reads a shell line into its tokens. It holds the token readers; the lexing cursor it hands each line to travels
 * through the line and takes one token from it at a time.
 */
final readonly class ShellLexer
{
    public function __construct(
        private HereDocumentBodyReader $bodies,
        private CommentReader $comments,
        private ArithmeticCommandReader $arithmeticCommands,
        private RedirectReader $redirects,
        private OperatorReader $operators,
        private ArgumentReader $arguments,
    ) {}

    /**
     * The tokens of a whole line.
     */
    public function lex(string $source, ShellDialect $dialect): LexedSource
    {
        $length = strlen($source);

        if (ShellLimit::SourceBytes->isPassedBy($length)) {
            throw LineRefused::pastLimit(ShellLimit::SourceBytes, 0);
        }

        $cursor = new LexingCursor($this, $source, $dialect);
        $tokens = $cursor->readRange();

        $cursor->assertNoBodyWaits();

        return LexedSource::from(['source' => $source, 'dialect' => $dialect, 'tokens' => $tokens]);
    }

    /**
     * Reads the token at the cursor with the first token reader that reads there; the argument reader reads whatever
     * is left.
     */
    public function readToken(LexingCursor $cursor): Token
    {
        foreach ($this->tokenReaders() as $reader) {
            if ($reader->reads($cursor)) {
                return $reader->read($cursor);
            }
        }

        return $this->arguments->read($cursor);
    }

    /**
     * Reads the bodies of the here documents waiting at the cursor.
     *
     * @param  LexingCursor  $cursor
     * @return list<HereDocumentBodyToken>
     */
    public function readBodies(LexingCursor $cursor): array
    {
        return $this->bodies->read($cursor);
    }

    /**
     * The token readers in the order they are tried.
     *
     * @return list<TokenReader>
     */
    private function tokenReaders(): array
    {
        return [
            $this->comments,
            $this->arithmeticCommands,
            $this->redirects,
            $this->operators,
            $this->arguments,
        ];
    }
}
