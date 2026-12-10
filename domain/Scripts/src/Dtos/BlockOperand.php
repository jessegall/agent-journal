<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\ScriptCondition;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class BlockOperand extends Dto
{
    /**
     * @param  list<ParsedStatement>  $whenTrue
     * @param  list<ParsedStatement>  $whenFalse
     */
    public function __construct(
        public readonly ScriptCondition $condition,
        public readonly array $whenTrue,
        public readonly array $whenFalse,
    ) {}
}
