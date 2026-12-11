<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\CountUnregistered;

final class CountUnregisteredHandler
{
    public function handle(CountUnregisteredCommand $command): int
    {
        return $command->itemId;
    }
}
