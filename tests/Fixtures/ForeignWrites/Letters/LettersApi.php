<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignWrites\Letters;

use App\Engine\Bus\CommandBus;

final readonly class LettersApi
{
    public function __construct(private CommandBus $commands) {}

    public function create(string $shelfId): void
    {
        $this->commands->dispatch(new CreateLetterCommand($shelfId));
    }

    public function countOf(string $shelfId): int
    {
        return strlen($shelfId);
    }
}
