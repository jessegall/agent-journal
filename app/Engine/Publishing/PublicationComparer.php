<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Dto\PublicationRequest;

/**
 * Compares the files an agent would get now with the version it has in use.
 */
final readonly class PublicationComparer
{
    public function __construct(private AgentFileGatherer $gatherer, private CommandBus $commands) {}

    /**
     * Gathers the agent's files and keeps whether they differ from its version in use.
     */
    public function compare(Actor $agent): void
    {
        $files = $this->gatherer->filesFor(PublicationRequest::of($agent));
        $data = CreatePublicationVersionData::new($files);

        $this->commands->dispatch(new ComparePublicationCommand($agent->actorId(), $data->digest()));
    }
}
