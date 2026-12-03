<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;
use Generator;

final class AfterCommitReplyHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        $nothing = yield new CardDrawn()->afterCommit();

        return $nothing ?? 'drawn';
    }
}
