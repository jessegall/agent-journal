<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Spatie\LaravelData\Dto;
use App\Scripts\Data\ScriptRange;

/**
 * One trigger's handler as the parser read it: the trigger keyword, where it stands in the source and its statements.
 */
final class ParsedHandler extends Dto
{
    /**
     * @param  list<ParsedStatement>  $statements
     */
    public function __construct(
        public readonly ScriptKeywordDefinition $trigger,
        public readonly ScriptRange $source,
        public readonly array $statements,
    ) {}
}
