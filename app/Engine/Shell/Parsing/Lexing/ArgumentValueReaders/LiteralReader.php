<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads plain text up to the end of the argument or the next character that may start another value. It is tried
 * last and always reads at least one character.
 */
final readonly class LiteralReader implements ArgumentValueReader
{
    /**
     * The stops.
     */
    private const string STOPS = "\\'\"\$`";

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return ! $cursor->isAtEnd();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        return $this->readUntil($cursor, LexingCursor::BOUNDARIES.self::STOPS);
    }

    /**
     * Reads plain text, at least one character, up to the first of these characters.
     */
    public function readUntil(LexingCursor $cursor, string $stops): ArgumentValue
    {
        $start = $cursor->position();

        $cursor->advance();

        $cursor->skipUntilAny($stops);

        return $cursor->valueFrom($start, ArgumentValueType::Literal);
    }
}
