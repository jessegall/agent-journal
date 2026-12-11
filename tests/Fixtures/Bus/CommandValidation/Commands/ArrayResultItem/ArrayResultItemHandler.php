<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\ArrayResultItem;

final class ArrayResultItemHandler
{
    /**
     * @return array<string, mixed>
     */
    public function handle(ArrayResultItemCommand $command): array
    {
        return [];
    }
}
