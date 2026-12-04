<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use App\Scripts\Data\ScriptCondition;
use Spatie\LaravelData\Dto;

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
