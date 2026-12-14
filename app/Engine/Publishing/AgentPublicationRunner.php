<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dtos\PublicationRequest;

/**
 * Makes sure a container agent's turn starts on the current version of its files: gathers them, keeps the version and
 * installs it, and gives the start the folder its container mounts.
 */
final readonly class AgentPublicationRunner
{
    public function __construct(
        private AgentFileGatherer $gatherer,
        private CommandBus $commands,
        private FilePublisher $publisher,
    ) {}

    /**
     * The start with the agent's installed files.
     */
    public function publishedStartOf(Actor $agent, DriverStartOptions $start): DriverStartOptions
    {
        $files = $this->gatherer->filesFor(PublicationRequest::of($agent));
        $data = CreatePublicationVersionData::from(['files' => PublishedFileData::collect($files)]);
        $version = $this->commands->dispatch(new CreatePublicationVersionCommand($agent->getKey(), $data));

        return $start->withInstructions($this->publisher->install($agent->getKey(), $version, $files));
    }
}
