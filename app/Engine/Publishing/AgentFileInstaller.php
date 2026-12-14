<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;

/**
 * Builds the files an agent gets now, writes them as a version beside its earlier ones, and points its next turn at the
 * version its publication has in use.
 */
final readonly class AgentFileInstaller
{
    public function __construct(
        private AgentFileGatherer $gatherer,
        private CommandBus $commands,
        private FilePublisher $publisher,
    ) {}

    /**
     * Installs the agent's files for the delivery of that number and gives the folder its container mounts.
     */
    public function install(Actor $agent, int $requestNumber, PublicationMode $mode = PublicationMode::ByHand): string
    {
        $files = $this->gatherer->filesFor(PublicationRequest::inMode($agent, $mode));
        $data = CreatePublicationVersionData::from(['files' => PublishedFileData::collect($files)]);

        $this->publisher->write($agent->getKey(), $data->digest(), $files);

        $command = new CreatePublicationVersionCommand($agent->getKey(), $requestNumber, $data, $mode);
        $publication = $this->commands->dispatch($command);

        foreach ($publication->selectedDigest as $digest) {
            $this->publisher->select($agent->getKey(), $digest);
        }

        return $this->publisher->folderOf($agent->getKey());
    }
}
