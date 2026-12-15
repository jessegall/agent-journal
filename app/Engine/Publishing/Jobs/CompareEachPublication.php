<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\PublishedFileReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gathers the files of every agent that has a version in use and compares them with the version it uses.
 */
final class CompareEachPublication implements ShouldQueue
{
    /**
     * Compares each agent's files of now with its version in use.
     */
    public function handle(
        PublishedFileReader $published,
        AgentFileGatherer $gatherer,
        ActorResolver $actors,
        CommandBus $commands,
    ): void {
        foreach ($published->actorIdsWithVersionInUse() as $actorId) {
            $files = $gatherer->filesFor(PublicationRequest::of($actors->actorOf($actorId)));
            $data = CreatePublicationVersionData::from(['files' => PublishedFileData::collect($files)]);

            $commands->dispatch(new ComparePublicationCommand($actorId, $data->digest()));
        }
    }
}
