<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use Generator;

final class AfterCommitReplyHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        $nothing = yield new AfterCommit(new CardDrawn());

        return $nothing ?? 'drawn';
    }
}
