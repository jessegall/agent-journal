<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;

final readonly class ContractWorkHandler implements CommandHandler
{
    public function __construct(private FixtureWork $work) {}

    public function handle(Command $child): mixed
    {
        return $this->work->assign($child);
    }
}
