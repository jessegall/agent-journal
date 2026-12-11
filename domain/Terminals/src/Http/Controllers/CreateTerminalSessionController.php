<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Terminals\Http\Requests\CreateTerminalSessionRequest;
use Illuminate\Http\JsonResponse;

/**
 * Starts a chat in a linked folder: an agent of the project's owner, and the run its hooks and tools call with.
 */
final readonly class CreateTerminalSessionController
{
    public function __construct(
        private ActorsStore $actors,
        private AgentsStore $agents,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the chat's agent and its run, and answers the run's name for the chat's own folder.
     */
    public function __invoke(CreateTerminalSessionRequest $request): JsonResponse
    {
        $owner = $request->owner();
        $subject = 'project:'.$request->project()->id;
        $participant = $this->actors->findOrFail($this->actors->create($owner)->id);
        $agent = $request->agent();
        $this->agents->create($owner, $participant, $agent);
        $command = new CreateDriverRunCommand($participant->getKey(), $subject, $request->tokenHash(), $agent->driver);

        /**
         * @var DriverRunResource $run
         */
        $run = $this->commands->dispatch($command);

        return new JsonResponse(['session' => strtolower($run->id), 'skills' => (object) []]);
    }
}
