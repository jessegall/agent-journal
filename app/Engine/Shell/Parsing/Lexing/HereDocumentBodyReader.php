<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders\DoubleQuoteReader;
use App\Engine\Shell\Parsing\Lexing\Dto\WaitingHereDocument;
use App\Engine\Shell\Parsing\Lexing\Tokens\HereDocumentBodyToken;

/**
 * Reads the bodies of the here documents waiting after a newline, each up to the line that holds only its delimiter.
 */
final readonly class HereDocumentBodyReader
{
    public function __construct(private DoubleQuoteReader $doubleQuotes) {}

    /**
     * Reads the body of every waiting here document, in the order they were opened.
     *
     * @param  LexingCursor  $cursor
     * @return list<HereDocumentBodyToken>
     */
    public function read(LexingCursor $cursor): array
    {
        $bodies = [];

        foreach ($cursor->takeWaitingBodies() as $waiting) {
            $bodies[] = $this->readBody($cursor, $waiting);
        }

        return $bodies;
    }

    /**
     * Reads the body of one here document and moves the cursor past its delimiter line.
     */
    private function readBody(
        LexingCursor $cursor,
        WaitingHereDocument $waiting,
    ): HereDocumentBodyToken {
        $start = $cursor->position();
        $end = $this->skipToDelimiterLine($cursor, $waiting);
        $body = new SourceSpan($start, $end);
        $argument = $this->bodyArgument($cursor, $waiting, $body);
        $hereDocument = $waiting->hereDocument->withBody($body, $argument);

        return HereDocumentBodyToken::from(['hereDocument' => $hereDocument, 'body' => $body]);
    }

    /**
     * Moves the cursor past the delimiter line and gives the offset it starts at, refusing the line when the here
     * document never ends.
     */
    private function skipToDelimiterLine(LexingCursor $cursor, WaitingHereDocument $waiting): int
    {
        while (true) {
            $lineStart = $cursor->position();
            $lineEnd = $cursor->lineEnd();
            $line = substr($cursor->source, $lineStart, $lineEnd - $lineStart);

            $cursor->moveTo($lineEnd);

            if ($this->isDelimiterLine($line, $waiting)) {
                $cursor->advance();

                return $lineStart;
            }

            if ($cursor->isAtEnd()) {
                $cursor->refuse(
                    $waiting->redirectPosition,
                    __('core.engine.shell.parsing.lexing.here_document_body.skip_to_delimiter_line.refuse'),
                );
            }

            $cursor->advance();
        }
    }

    /**
     * Whether the line holds only the here document's delimiter, after its leading tabs for <<-.
     */
    private function isDelimiterLine(string $line, WaitingHereDocument $waiting): bool
    {
        $hereDocument = $waiting->hereDocument;
        $candidate = $line;

        if ($hereDocument->stripsTabs) {
            $candidate = ltrim($line, "\t");
        }

        return $candidate === $hereDocument->delimiter;
    }

    /**
     * The body read as an argument, where parameters and substitutions count, for an unquoted here document.
     *
     * @param  LexingCursor  $cursor
     * @param  WaitingHereDocument  $waiting
     * @param  SourceSpan  $body
     * @return Option<Argument>
     */
    private function bodyArgument(
        LexingCursor $cursor,
        WaitingHereDocument $waiting,
        SourceSpan $body,
    ): Option {
        if ($waiting->hereDocument->isQuoted) {
            return None::create();
        }

        $range = $cursor->range($body->start, $body->end);
        $values = $this->doubleQuotes->readInside($range, '');

        return new Some(Argument::from(['span' => $body, 'values' => $values]));
    }
}
