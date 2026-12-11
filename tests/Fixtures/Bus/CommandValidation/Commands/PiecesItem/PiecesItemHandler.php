<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\PiecesItem;

final class PiecesItemHandler
{
    public function handle(PiecesItemCommand $command): int
    {
        return count($command->pieces);
    }
}
