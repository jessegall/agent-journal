<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Processes\ProcessAdministration;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\RequestTransitionRefused;

final readonly class CancelShellRequestHandler implements CommandHandler
{
    public function __construct(private ProcessAdministration $administration) {}

    /**
     * @throws RequestTransitionRefused
     */
    public function handle(CancelShellRequestCommand $command): string
    {
        $actor = $command->dispatchedBy();
        $request = ShellRequestResolver::forChange($command->requestId)->locked()->one()->resolve();

        if (! $this->administration->isGrantedToCaller() && ! $request->isByActor($actor)) {
            throw RequestTransitionRefused::notTheRequester();
        }

        $request->cancelEdition();

        return $request->getKey();
    }
}
