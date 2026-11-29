<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\CommandHandler;

final class QueueCardHandler implements CommandHandler
{
    /**
     * @return HandlerAnswer<string>
     */
    public function handle(CardCommand $command): HandlerAnswer
    {
        return HandlerAnswer::of('queued')->then(new DrawCardCommand());
    }
}
