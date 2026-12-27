<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CreatePluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Jobs\DockCreatedProposal;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\ReleaseStager;
use Domain\Plugins\Support\WorkingFolderReader;
use Generator;

/**
 * Makes the proposal, or gives back the same one while it still waits.
 */
#[Handles(CreatePluginProposalCommand::class)]
final readonly class CreatePluginProposalHandler extends CommandHandler
{
    public function __construct(private ReleaseStager $stager, private WorkingFolderReader $folders) {}

    /**
     * Loads the plugin at once when it comes from a place an owner chose before. Any other address is contacted only once
     * an owner says so.
     *
     * @param  CreatePluginProposalCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, DockCreatedProposal, mixed, PluginProposal>
     */
    public function handle(CreatePluginProposalCommand $command, Actor $actor): Generator
    {
        $source = $command->data->toSource();

        foreach (PluginProposal::query()->forActor($actor)->waiting()->about($source)->option() as $waiting) {
            return $waiting;
        }

        $projectId = $this->folders->workingFolderOf($actor->actorId())
            ->map(static fn (WorkingFolder $folder): string => $folder->projectId);

        $proposal = PluginProposal::create($actor, $command->data, $projectId);

        if (Plugin::isKnownSource($source)) {
            $proposal->keepRelease($this->stager->stage($source, $actor));
        }

        yield new DockCreatedProposal($proposal->id);

        return $proposal;
    }
}
