<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateSubagentCheckout;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateSubagentCheckoutData;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectRunCheckout;
use Generator;
use Illuminate\Container\Attributes\Config;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Handles(CreateSubagentCheckoutCommand::class)]
final readonly class CreateSubagentCheckoutHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The subagent's share of its parent's checkout, or its own copy of the project on a branch of its own, linked to
     * its assignment and prepared by its job after the commit.
     *
     * @param  CreateSubagentCheckoutCommand  $command
     * @param  Actor  $childActor
     * @param  InboxResource  $inbox
     * @param  CreateSubagentCheckoutData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, ProjectCheckout>
     */
    public function handle(
        CreateSubagentCheckoutCommand $command,
        Actor $childActor,
        InboxResource $inbox,
        CreateSubagentCheckoutData $data,
    ): Generator {
        $owner = $this->mountedCheckoutOf($command->runId);

        if ($data->mode->is(DispatchMode::Direct)) {
            return ProjectCheckout::createShare($childActor, $owner, CheckoutPlacement::reader($inbox->id));
        }

        $copyData = CreateProjectCheckoutData::from(FolderMode::Worktree);
        $installation = Installation::of($this->installation);

        $copy = $owner->project->startCheckoutFor(
            $childActor,
            $copyData,
            $installation,
            $this->disk->space(),
            $this->neededBytes,
        );

        $copy->linkAssignment($inbox);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return $copy;
    }

    /**
     * The checkout the run mounted, locked, while it is still active; a run in its scratch folder has none.
     */
    private function mountedCheckoutOf(string $runId): ProjectCheckout
    {
        $mounted = ProjectRunCheckout::query()->forRun($runId)->option();
        $owner = $mounted->map(self::checkoutOf(...))->filter(self::isActive(...));

        return $owner->getOrThrow(ProjectRefused::dispatch('no_checkout'));
    }

    /**
     * The checkout the run's record names, locked.
     */
    private static function checkoutOf(ProjectRunCheckout $mounted): ProjectCheckout
    {
        return $mounted->checkout()->lockForUpdate()->firstOrFail();
    }

    /**
     * Whether the checkout has not ended.
     */
    private static function isActive(ProjectCheckout $checkout): bool
    {
        return $checkout->isActive();
    }
}
