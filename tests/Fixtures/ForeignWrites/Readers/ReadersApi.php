<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Readers;

use App\Engine\Bus\CommandBus;

final readonly class ReadersApi
{
    public function __construct(private CommandBus $commands) {}

    public function create(string $shelfId): void
    {
        $this->commands->dispatch(new CreateReaderCommand($shelfId));
    }

    public function update(string $shelfId): void
    {
        $this->commands->dispatch(new UpdateReaderCommand($shelfId));
    }

    public function countOf(string $shelfId): int
    {
        return strlen($shelfId);
    }
}
