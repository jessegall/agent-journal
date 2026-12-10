<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\PiecesItem;

use App\Deprecated\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Contracts\Piece;

/**
 * A command carrying a list typed on a contract, whatever class is behind each part.
 *
 * @extends Command<int>
 */
final readonly class PiecesItemCommand extends Command
{
    /**
     * @param  list<Piece>  $pieces
     */
    public function __construct(public array $pieces) {}
}
