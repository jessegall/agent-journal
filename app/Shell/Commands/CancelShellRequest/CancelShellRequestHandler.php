<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

final readonly class CancelShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('project')]
        private ShellRequestResolver $request,

    ) {}

    /**
     * @throws RequestTransitionRefused
     */
    public function handle(CancelShellRequestCommand $command): ShellRequest
    {
        $request = $this->request->resolve();

        $request->cancelEdition();

        return $request;
    }
}
