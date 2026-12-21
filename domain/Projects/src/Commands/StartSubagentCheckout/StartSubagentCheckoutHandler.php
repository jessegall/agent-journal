<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StartSubagentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\StartSubagentCheckoutData;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(StartSubagentCheckoutCommand::class)]
final readonly class StartSubagentCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private FolderSourceResolver $folderSources,
        private CheckoutGitRunner $git,
        private InstallationId $installation,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The subagent's share of the checkout its parent's run mounted, or its own copy of it on a branch of its own from the
     * commit the parent stands on, linked to its assignment and prepared by its job after the commit. A subagent
     * that only reads gets none when the run works in no project; one that writes is then refused.
     *
     * @param  StartSubagentCheckoutCommand  $command
     * @param  DriverRun  $run
     * @param  Actor  $childActor
     * @param  InboxContract  $inbox
     * @param  StartSubagentCheckoutData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, Option<ProjectCheckout>>
     */
    public function handle(
        StartSubagentCheckoutCommand $command,
        DriverRun $run,
        Actor $childActor,
        InboxContract $inbox,
        StartSubagentCheckoutData $data,
    ): Generator {
        $mounted = ProjectCheckout::query()->forRun($run)->lockForUpdate()->option();

        $worksInProject = $run->working_folder->reject(WorkingFolderReader::SCRATCH_FOLDER)->isDefined();

        if ($data->mode->is(DispatchMode::Direct) && ! $worksInProject) {
            return None::create();
        }

        $owner = $mounted->getOrThrow(ProjectRefused::noCheckout());

        if ($data->mode->is(DispatchMode::Direct)) {
            return new Some(ProjectCheckout::createShare(
                $childActor,
                $owner,
                CheckoutLocation::reader($command->inboxId),
            ));
        }

        $parentFolder = $this->folderSources->gitFolderOf($owner->storage->asResource());
        $start = $this->git->read($parentFolder);

        $copy = $owner->project->startCheckoutFor(
            $childActor,
            CreateProjectCheckoutData::fromFolderMode(FolderMode::Worktree),
            Installation::of($this->installation),
            $this->disk->space(),
            $this->neededBytes,
            new Some($owner),
        );

        $copy->linkAssignment($inbox, $start);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return new Some($copy);
    }
}
