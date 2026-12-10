<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Contracts\CommandHandler;

final class QueueCardHandler implements CommandHandler
{
    /**
     * @return HandlerResult<string>
     */
    public function handle(CardCommand $command): HandlerResult
    {
        return HandlerResult::of('queued')->then(new DrawCardCommand());
    }
}
