<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\QueueCard;

use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;

final class QueueCardHandler implements CommandHandler
{
    /**
     * @return HandlerAnswer<string>
     */
    public function handle(QueueCardCommand $command): HandlerAnswer
    {
        return HandlerAnswer::of($command->acknowledgement)->then(new DrawCardCommand($command->deck));
    }
}
