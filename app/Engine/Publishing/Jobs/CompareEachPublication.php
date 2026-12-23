<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gathers the files of every agent that runs and has a version in use, and compares them with that version. One that
 * stopped is compared once it runs again.
 */
final class CompareEachPublication implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    /**
     * It may take a minute with many agents, so it runs with the workers for long work and holds no ordinary job. Changes
     * that come while it waits share one run.
     */
    public string $connection = 'images';

    /**
     * The queue those workers read.
     */
    public string $queue = 'images';

    /**
     * Compares the files of now of each agent that runs with its version in use.
     */
    public function handle(
        PublishedFileReader $published,
        DriverRunStore $runs,
        AgentFileGatherer $gatherer,
        ActorResolver $actors,
        CommandBus $commands,
    ): void {
        $actorIds = array_intersect($published->actorIdsWithVersionInUse(), $runs->actorIdsWithOpenRun());

        foreach ($actorIds as $actorId) {
            $files = $gatherer->filesFor(PublicationRequest::of($actors->actorOf($actorId)));
            $data = CreatePublicationVersionData::new($files);

            $commands->dispatch(new ComparePublicationCommand($actorId, $data->digest()));
        }
    }
}
