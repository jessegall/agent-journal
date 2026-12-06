<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Contracts;

/**
 * One part of a shop item, whatever class is behind it.
 */
interface Piece
{
    public function label(): string;
}
