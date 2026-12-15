<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dtos\ListedFolder;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\TransferChangeType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Jobs\PreviewProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\ProjectsApi;
use Illuminate\Support\Facades\Bus;
use PhpOption\None;

/**
 * Seeds transfers of files between a project's linked machine and the journal.
 */
trait SeedsTransfers
{
    use SeedsLinks;
    use SeedsStorage;

    /**
     * Links the ready project to a folder on a machine and gives back the key its scripts send.
     */
    private function linkProject(Project $project): string
    {
        $this->domain(ProjectsApi::class)->createLink($project->id);

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());
        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        return $this->linkOf($project)->key()->get();
    }

    /**
     * A transfer started from the machine's printed file list, its preview not made yet.
     */
    private function transferOf(
        Project $project,
        string $machineList,
        TransferDirection $direction = TransferDirection::Send,
    ): ProjectTransfer {
        Bus::fake([PreviewProjectTransfer::class]);

        $data = CreateProjectTransferData::from(['direction' => $direction, 'machineList' => $machineList]);

        $created = $this->dispatch(new CreateProjectTransferCommand($project->id, $data));

        return $project->fresh()->getTransfer($created->id);
    }

    /**
     * A transfer whose preview moves README in its direction, against the journal's listed files.
     */
    private function previewedTransferOf(
        Project $project,
        string $machineList,
        string $serverList,
        TransferDirection $direction = TransferDirection::Send,
    ): ProjectTransfer {
        $transfer = $this->transferOf($project, $machineList, $direction);

        $change = TransferChangeData::from([
            'path' => 'README',
            'type' => TransferChangeType::Changed,
            'bytes' => 4,
            'isTracked' => true,
            'isModeOnly' => false,
        ]);

        $isSend = $direction->is(TransferDirection::Send);
        $sending = $isSend ? [$change] : [];
        $getting = $isSend ? [] : [$change];
        $preview = TransferPreviewData::from(['sending' => $sending, 'getting' => $getting, 'unsupported' => []]);
        $data = UpdateProjectTransferData::previewed(ListedFolder::fromPrinted($serverList), $preview, None::create());

        $this->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));

        return $project->fresh()->getTransfer($transfer->id);
    }
}
