<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CompleteBrief;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Support\GivenBriefReader;

#[Handles(CompleteBriefCommand::class)]
final readonly class CompleteBriefHandler extends CommandHandler
{
    public function __construct(private GivenBriefReader $briefs, private DriverRunStore $runs) {}

    /**
     * Answers the brief with its record.
     */
    public function handle(CompleteBriefCommand $command, Actor $actor): void
    {
        $record = $command->result;
        $brief = $this->briefs->about($command->briefId, $actor->actorId(), $record, $command->holderRevision);

        $run = $this->runs->findFirst(DriverRunFilters::newestOfActors([$actor->actorId()]));

        $brief->answerWith($record, $run);
    }
}
