<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Answers\AfterCommit;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\CommandHandler;

final class AfterCommitResultHandler implements CommandHandler
{
    /**
     * @return HandlerAnswer<AfterCommit>
     */
    public function handle(CardCommand $command): HandlerAnswer
    {
        return HandlerAnswer::of(new AfterCommit(new CardDrawn()));
    }
}
