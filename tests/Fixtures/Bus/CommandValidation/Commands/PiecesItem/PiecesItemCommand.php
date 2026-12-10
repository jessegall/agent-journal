<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\PiecesItem;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Tests\Fixtures\Bus\CommandValidation\Contracts\Piece;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command carrying a list typed on a contract, whatever class is behind each part.
 *
 * @extends Command<int>
 */
#[Authorize(FixturePolicy::class, AccessType::Update)]
final readonly class PiecesItemCommand extends Command
{
    /**
     * @param  list<Piece>  $pieces
     */
    public function __construct(public array $pieces) {}
}
