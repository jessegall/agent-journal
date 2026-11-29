<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\PhpStan\HandlerAnswerType\CardDrawn;

final readonly class AfterCommitFactHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, null>
     */
    public function handle(Command $child): Generator
    {
        yield new AfterCommit(new CardDrawn());

        return null;
    }
}
