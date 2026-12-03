<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\QueueCard;

use App\Bus\Results\HandlerResult;
use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;

final class QueueCardHandler implements CommandHandler
{
    /**
     * @return HandlerResult<string>
     */
    public function handle(QueueCardCommand $command): HandlerResult
    {
        return HandlerResult::of($command->acknowledgement)->then(new DrawCardCommand($command->deck));
    }
}
