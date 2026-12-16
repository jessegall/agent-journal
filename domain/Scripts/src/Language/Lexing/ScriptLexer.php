<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing;

use Domain\Scripts\Language\Lexing\TokenReaders\CommentReader;
use Domain\Scripts\Language\Lexing\TokenReaders\LineBreakReader;
use Domain\Scripts\Language\Lexing\TokenReaders\SymbolReader;
use Domain\Scripts\Language\Lexing\TokenReaders\TextReader;
use Domain\Scripts\Language\Lexing\TokenReaders\TokenReader;
use Domain\Scripts\Language\Lexing\TokenReaders\UnreadableReader;
use Domain\Scripts\Language\Lexing\TokenReaders\WordReader;

/**
 * Reads a script into its tokens. It holds the token readers; the cursor travels through the script, and each reader
 * takes its token from it.
 */
final readonly class ScriptLexer
{
    /**
     * The readers in the order they are tried; the last one reads what no other does.
     *
     * @var list<TokenReader>
     */
    private array $readers;

    public function __construct()
    {
        $this->readers = [
            new LineBreakReader(),
            new CommentReader(),
            new TextReader(),
            new SymbolReader(),
            new WordReader(),
            new UnreadableReader(),
        ];
    }

    /**
     * The tokens of a script in the order they were written.
     *
     * @param  ScriptSource  $source
     * @return list<ScriptToken>
     */
    public function lex(ScriptSource $source): array
    {
        $cursor = new ScriptCursor($source->text);
        $tokens = [];

        $cursor->skipBlanks();

        while (! $cursor->isAtEnd()) {
            $tokens[] = $this->readToken($cursor);

            $cursor->skipBlanks();
        }

        return $tokens;
    }

    /**
     * The token at the cursor, read by the first reader that reads there.
     */
    private function readToken(ScriptCursor $cursor): ScriptToken
    {
        $reader = array_find($this->readers, static fn (TokenReader $reader): bool => $reader->reads($cursor));

        return $reader->read($cursor);
    }
}
