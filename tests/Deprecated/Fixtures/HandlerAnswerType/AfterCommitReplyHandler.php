<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

final class AfterCommitReplyHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        $nothing = yield new AfterCommit(new CardDrawn());

        return $nothing ?? 'drawn';
    }
}
