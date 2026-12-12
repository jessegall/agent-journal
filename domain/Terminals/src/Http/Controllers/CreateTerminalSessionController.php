<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Terminals\Commands\CreateTerminalSession\CreateTerminalSessionCommand;
use Domain\Terminals\Http\Requests\CreateTerminalSessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * Starts a chat in a linked folder: an agent of the project's owner, and the run its hooks and tools call with.
 */
final readonly class CreateTerminalSessionController
{
    public function __construct(
        private CommandBus $commands,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Creates the chat's agent and its run, and answers the run's name for the chat's own folder.
     */
    public function __invoke(CreateTerminalSessionRequest $request): JsonResponse
    {
        $authenticatedActorId = $request->owner()->getKey();
        $projectId = $request->project()->id;
        $provider = $this->providers->of($request->providerKey());
        $agent = $request->agent($provider);

        $command = new CreateTerminalSessionCommand(
            $authenticatedActorId,
            $projectId,
            $agent,
            $request->tokenHash(),
            $provider,
            $request->newLocalAccountId(),
        );

        /**
         * @var DriverRunResource $run
         */
        $run = $this->commands->dispatch($command);

        return new JsonResponse(['session' => strtolower($run->id), 'skills' => (object) []]);
    }
}
