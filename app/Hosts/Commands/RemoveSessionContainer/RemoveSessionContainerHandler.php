<?php

declare(strict_types=1);

namespace App\Hosts\Commands\RemoveSessionContainer;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\RemoveSessionNetwork\RemoveSessionNetworkCommand;
use App\Hosts\HelperContainerRunner;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\Payloads\HostContainerRunsPayload;
use App\Values\HostInstructionSource;
use Generator;

final readonly class RemoveSessionContainerHandler implements CommandHandler
{
    public function __construct(
        private HostInstructions $instructions,
        private HelperContainerRunner $runs,
    ) {}

    /**
     * @return Generator<int, RemoveSessionNetworkCommand, string, string>
     */
    public function handle(RemoveSessionContainerCommand $command): Generator
    {
        $this->instructions->runContainers(
            $command->hostId,
            HostInstructionSource::fromJournal(),
            HostContainerRunsPayload::from(['runs' => [$this->runs->sessionFilesRemove($command->sessionId)]]),
        );

        return yield new RemoveSessionNetworkCommand($command->hostId, $command->sessionId);
    }
}
