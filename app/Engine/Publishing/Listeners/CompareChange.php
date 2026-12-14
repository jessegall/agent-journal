<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\PublishedFileReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Compares, in the background after a change of what agents get, the files each agent would get with the ones it has.
 */
final readonly class CompareChange implements ShouldQueue
{
    public function __construct(
        private PublishedFileReader $published,
        private AgentFileGatherer $gatherer,
        private ActorResolver $actors,
        private CommandBus $commands,
    ) {}

    /**
     * Gathers the files of every agent that has a version in use.
     */
    public function handle(BusMessage $event): void
    {
        foreach ($this->published->actorIdsWithVersionInUse() as $actorId) {
            $files = $this->gatherer->filesFor(PublicationRequest::of($this->actors->actorOf($actorId)));
            $data = CreatePublicationVersionData::from(['files' => PublishedFileData::collect($files)]);

            $this->commands->dispatch(new ComparePublicationCommand($actorId, $data->digest()));
        }
    }
}
