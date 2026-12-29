<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ChooseJournalDesignSystem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemChoosing;

#[Handles(ChooseJournalDesignSystemCommand::class)]
final readonly class ChooseJournalDesignSystemHandler extends CommandHandler
{
    public function __construct(private DesignSystemChoosing $choosing) {}

    /**
     * Chooses it, or ends the choice.
     */
    public function handle(ChooseJournalDesignSystemCommand $command, Actor $actor): void
    {
        $this->choosing->choose(ArtifactSystemChoice::JOURNAL, $actor, $command->data->system);
    }
}
