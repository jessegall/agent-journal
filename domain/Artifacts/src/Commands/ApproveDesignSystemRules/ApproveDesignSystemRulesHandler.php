<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ApproveDesignSystemRules;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemChoosing;

#[Handles(ApproveDesignSystemRulesCommand::class)]
final readonly class ApproveDesignSystemRulesHandler extends CommandHandler
{
    public function __construct(private DesignSystemChoosing $choosing) {}

    /**
     * Notes the yes on each choice of that version the person may change.
     */
    public function handle(ApproveDesignSystemRulesCommand $command, Artifact $artifact, Actor $actor): void
    {
        $choices = $this->choosing->requireChangeableAt($actor, $artifact->id, $command->data->version);

        foreach ($choices as $choice) {
            $choice->approveRules($artifact, $actor);
        }
    }
}
