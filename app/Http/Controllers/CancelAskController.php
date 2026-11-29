<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Api\Supervision\CancelAskPayload;
use App\Asks\Commands\CancelAsk\CancelAskCommand;
use App\Asks\Contracts\AskReader;
use App\Asks\Data\AskCard;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Values\AskReference;

final readonly class CancelAskController
{
    #[Dispatches(CancelAskCommand::class)]
    public function __invoke(CancelAskPayload $call, AskReader $asks, CommandBus $commands): AskCard
    {
        $reference = $commands->run(new CancelAskCommand(new AskReference(strtolower($call->id))));

        return $asks->card($reference);
    }
}
