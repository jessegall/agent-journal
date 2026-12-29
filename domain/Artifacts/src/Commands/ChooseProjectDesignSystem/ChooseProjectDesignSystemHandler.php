<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ChooseProjectDesignSystem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemChoosing;
use Domain\Projects\ProjectsDomain;

#[RequiresOptionalDomain(ProjectsDomain::class)]
#[Handles(ChooseProjectDesignSystemCommand::class)]
final readonly class ChooseProjectDesignSystemHandler extends CommandHandler
{
    public function __construct(private DesignSystemChoosing $choosing) {}

    /**
     * Chooses it, or ends the choice.
     */
    public function handle(ChooseProjectDesignSystemCommand $command, Actor $actor): void
    {
        $scope = ArtifactSystemChoice::scopeOfProject($command->projectId);

        $this->choosing->choose($scope, $actor, $command->data->system);
    }
}
