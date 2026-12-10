<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;
use App\States\Decisions\StateReplyDecision;

final class DecisionResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): StateReplyDecision
    {
        return StateReplyDecision::allow();
    }
}
