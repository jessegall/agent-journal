<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\CancelCommandRequest;

use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Exceptions\RequestTransitionRefused;
use App\CommandRules\Models\CommandRequest;
use App\Processes\ProcessAdministration;

final readonly class CancelCommandRequestHandler implements CommandHandler
{
    public function __construct(private ProcessAdministration $administration) {}

    /**
     * @throws RequestTransitionRefused
     */
    public function handle(CancelCommandRequestCommand $command): string
    {
        $actor = $command->dispatchedBy();
        $request = CommandRequest::findLockedForChange($command->requestId);

        if (! $this->administration->isGrantedToCaller() && ! $request->isByActor($actor)) {
            throw RequestTransitionRefused::notTheRequester();
        }

        $request->cancelEdition();

        return $request->getKey();
    }
}
