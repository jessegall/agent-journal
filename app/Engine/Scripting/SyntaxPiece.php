<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Enums\SyntaxPieceType;

/**
 * One piece after a word of the script language, and the property of the node it fills.
 */
final readonly class SyntaxPiece
{
    /**
     * @param  SyntaxPieceType  $type
     * @param  string  $name
     * @param  list<string>  $choices  the words the piece may be, for a choice
     */
    public function __construct(public SyntaxPieceType $type, public string $name, public array $choices = []) {}
}
