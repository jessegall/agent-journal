<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\CancelShellRequest;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;

/**
 * @deprecated
 */
final readonly class CancelShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('project')]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @throws RequestTransitionRefused
     */
    public function handle(CancelShellRequestCommand $command): ShellRequest
    {
        $request = $this->request->byId($command->requestId)->resolve();

        $request->cancelEdition();

        return $request;
    }
}
