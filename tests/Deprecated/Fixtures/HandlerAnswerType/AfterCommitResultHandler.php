<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Contracts\CommandHandler;

final class AfterCommitResultHandler implements CommandHandler
{
    /**
     * @return HandlerResult<AfterCommit>
     */
    public function handle(CardCommand $command): HandlerResult
    {
        return HandlerResult::of(new AfterCommit(new CardDrawn()));
    }
}
