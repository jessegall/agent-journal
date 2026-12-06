<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Processes\ProcessAdministration;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Locked;

final readonly class CancelShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private ProcessAdministration $administration,

    ) {}

    /**
     * @throws RequestTransitionRefused
     */
    public function handle(CancelShellRequestCommand $command): string
    {
        $actor = $command->dispatchedBy();
        $request = $this->request->withIdAndProject($command->requestId)->one()->resolve();

        if (! $this->administration->isGrantedToCaller() && ! $request->isByActor($actor)) {
            throw RequestTransitionRefused::notTheRequester();
        }

        $request->cancelEdition();

        return $request->getKey();
    }
}
