<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApprovePluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Generator;

/**
 * Approves exactly the release the proposal holds.
 */
#[Handles(ApprovePluginProposalCommand::class)]
final readonly class ApprovePluginProposalHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Approves the release and updates the project to it, or switches the plugin on there when it is new.
     *
     * @param  ApprovePluginProposalCommand  $command
     * @param  PluginProposal  $proposal
     * @param  Actor  $actor
     * @return Generator<int, UndockProposal, mixed, PluginProposal>
     */
    public function handle(
        ApprovePluginProposalCommand $command,
        PluginProposal $proposal,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        $release = $proposal->releaseToApprove();

        if ($release->isStaged()) {
            $approval = new ApprovePluginReleaseCommand($release->plugin_id, $release->id, $release->digest);

            $this->commands->dispatch($approval);
        }

        foreach ($proposal->project_id as $projectId) {
            $this->commands->dispatch(self::commandFor($command, $release, $projectId));
        }

        $proposal->approve();

        yield new UndockProposal($proposal->id);

        return $proposal;
    }

    /**
     * What brings the release to the project.
     */
    private static function commandFor(
        ApprovePluginProposalCommand $command,
        PluginRelease $release,
        string $projectId,
    ): UpdateProjectPluginCommand|SwitchPluginOnCommand {
        $pluginId = $release->plugin_id;

        foreach ($release->root->findUseIn($projectId) as $choice) {
            $data = UpdateProjectPluginData::new($release->digest, $command->seenRevision);

            return new UpdateProjectPluginCommand($pluginId, $choice->id, $release->id, $data);
        }

        return new SwitchPluginOnCommand(
            $pluginId,
            $release->id,
            $projectId,
            $command->seenRevision,
            $command->checkoutId,
        );
    }
}
