<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

/**
 * One piece of a script, with the comments above it: a line, or a whole block from its ON to its END.
 */
final readonly class ScriptPiece
{
    /**
     * @param  ScriptPieceType  $type
     * @param  list<string>  $lines
     */
    public function __construct(public ScriptPieceType $type, public array $lines) {}
}
