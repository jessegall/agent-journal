<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Models\AgentPublication;

/**
 * Starts a container agent's turn on the version of its files in use: an agent that has none yet gets the files of now,
 * and one that has one keeps it until its files are published again.
 */
final readonly class AgentPublicationRunner
{
    public function __construct(
        private AgentFileInstaller $installer,
        private FilePublisher $publisher,
    ) {}

    /**
     * The start with the folder of the agent's files in use.
     */
    public function publishedStartOf(Actor $agent, DriverStartOptions $start): DriverStartOptions
    {
        $publication = AgentPublication::query()->forActor($agent->getKey())->option();

        $inUse = $publication->filter(static fn (AgentPublication $found): bool => $found->hasVersionInUse());

        foreach ($inUse as $found) {
            return $start->withInstructions($this->publisher->folderOf($agent->getKey()));
        }

        $requestNumber = $publication->map(self::requestNumberOf(...))->getOrElse(0);

        return $start->withInstructions($this->installer->install($agent, $requestNumber));
    }

    /**
     * The number of the delivery requested last.
     */
    private static function requestNumberOf(AgentPublication $publication): int
    {
        return $publication->requested_number;
    }
}
