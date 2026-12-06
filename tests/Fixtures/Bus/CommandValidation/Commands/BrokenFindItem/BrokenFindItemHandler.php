<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\BrokenFindItem;

final class BrokenFindItemHandler
{
    public function handle(BrokenFindItemCommand $command): void {}
}
