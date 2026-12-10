<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\HandlerResult;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;

final class QueueDispatchHandler implements CommandHandler
{
    /**
     * @return HandlerResult<string>
     */
    public function handle(QueueDispatchCommand $command): HandlerResult
    {
        return HandlerResult::of($command->acknowledgement)->then(new ReadDispatchResultCommand($command->deck));
    }
}
