<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateSubagentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Options\Some;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateSubagentCheckoutData;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(CreateSubagentCheckoutCommand::class)]
final readonly class CreateSubagentCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private FolderSourceResolver $folderSources,
        private CheckoutGitRunner $git,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The subagent's share of the checkout its parent's run mounted, or its own copy of it on a branch of its own from the
     * commit the parent stands on, linked to its assignment and prepared by its job after the commit. A run that mounted
     * no checkout, or one that is no longer there, is refused.
     *
     * @param  CreateSubagentCheckoutCommand  $command
     * @param  DriverRun  $run
     * @param  Actor  $childActor
     * @param  InboxResource  $inbox
     * @param  CreateSubagentCheckoutData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, ProjectCheckout>
     */
    public function handle(
        CreateSubagentCheckoutCommand $command,
        DriverRun $run,
        Actor $childActor,
        InboxResource $inbox,
        CreateSubagentCheckoutData $data,
    ): Generator {
        $owner = ProjectCheckout::query()
            ->forRun($run)
            ->lockForUpdate()
            ->option()
            ->getOrThrow(ProjectRefused::dispatch('no_checkout'));

        if ($data->mode->is(DispatchMode::Direct)) {
            return ProjectCheckout::createShare($childActor, $owner, CheckoutPlacement::reader($command->inboxId));
        }

        $copyData = CreateProjectCheckoutData::from(FolderMode::Worktree);
        $installation = Installation::of($this->installation);
        $parentFolder = $this->folderSources->gitFolderOf($owner->storage);
        $start = $this->git->read($parentFolder);

        $copy = $owner->project->startCheckoutFor(
            $childActor,
            $copyData,
            $installation,
            $this->disk->space(),
            $this->neededBytes,
            new Some($owner),
        );

        $copy->linkAssignment($inbox, $start);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return $copy;
    }
}
