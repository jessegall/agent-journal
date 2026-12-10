<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\ScriptRange;
use Spatie\LaravelData\Dto;

/**
 * One trigger's handler as the parser read it: the trigger keyword, where it stands in the source and its statements.
 *
 * @deprecated
 */
final class ParsedHandler extends Dto
{
    /**
     * @param  list<ParsedStatement>  $statements
     * @param  class-string|null  $input
     */
    public function __construct(
        public readonly ScriptKeywordDefinition $trigger,
        public readonly ScriptRange $source,
        public readonly array $statements,
        public readonly string|null $input = null,
    ) {}
}
