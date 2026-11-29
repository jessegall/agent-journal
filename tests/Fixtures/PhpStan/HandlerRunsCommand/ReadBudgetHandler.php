<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;

final readonly class ReadBudgetHandler implements CommandHandler
{
    public function __construct(private FixtureReadBudget $budget) {}

    public function handle(Command $child): mixed
    {
        return $this->budget->run(fn () => $child::class);
    }
}
