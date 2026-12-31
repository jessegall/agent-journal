<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CreatePluginProposal;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Jobs\DockCreatedProposal;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginProposal;
use Domain\Plugins\Support\ReleaseStager;
use Domain\Plugins\Support\StagedPluginFiles;
use Domain\Plugins\Support\WorkingFolderReader;
use Generator;
use Override;

/**
 * Makes the proposal, or gives back the same one while it still waits.
 *
 * @implements StagesData<CreatePluginProposalCommand>
 */
#[Handles(CreatePluginProposalCommand::class)]
final readonly class CreatePluginProposalHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private ReleaseStager $stager,
        private WorkingFolderReader $folders,
    ) {}

    /**
     * The files of the source, fetched before the transaction.
     *
     * @param  CreatePluginProposalCommand  $command
     * @return StagedPluginFiles
     */
    #[Override]
    public function stagedFor(Command $command): StagedPluginFiles
    {
        return $this->stager->filesOf(fn (): Option => $this->sourceOf($command));
    }

    /**
     * The source to load at once; none when the same proposal waits or an owner has not chosen the place.
     *
     * @param  CreatePluginProposalCommand  $command
     * @return Option<StagePluginReleaseData>
     */
    private function sourceOf(CreatePluginProposalCommand $command): Option
    {
        $source = $command->data->toSource();
        $proposals = PluginProposal::query()->forActorId($command->authenticatedActorId);
        $waiting = $proposals->waiting()->about($source)->option();

        return Option::when($waiting->isEmpty() && Plugin::isKnownSource($source), static fn () => $source);
    }

    /**
     * Loads the plugin at once when it comes from a place an owner chose before. Any other address is contacted only once
     * an owner says so.
     *
     * @param  CreatePluginProposalCommand  $command
     * @param  Actor  $actor
     * @param  StagedPluginFiles  $files
     * @return Generator<int, DockCreatedProposal, mixed, PluginProposal>
     */
    public function handle(CreatePluginProposalCommand $command, Actor $actor, StagedPluginFiles $files): Generator
    {
        $source = $command->data->toSource();

        foreach (PluginProposal::query()->forActor($actor)->waiting()->about($source)->option() as $waiting) {
            return $waiting;
        }

        $projectId = $this->folders->workingFolderOf($actor->actorId())
            ->map(static fn (WorkingFolder $folder): string => $folder->projectId);

        $proposal = PluginProposal::create($actor, $command->data, $projectId);

        if (Plugin::isKnownSource($source)) {
            $release = $this->stager->record($files, $actor);

            $proposal->keepNewerRelease($release);
        }

        yield new DockCreatedProposal($proposal->id);

        return $proposal;
    }
}
