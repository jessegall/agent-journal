<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Spatie\LaravelData\Dto;
use App\Scripts\Data\BooleanOperand;

final class BlockOperand extends Dto
{
    /**
     * @param  list<ParsedStatement>  $whenTrue
     * @param  list<ParsedStatement>  $whenFalse
     */
    public function __construct(
        public readonly BooleanOperand $condition,
        public readonly array $whenTrue,
        public readonly array $whenFalse,
    ) {}
}
