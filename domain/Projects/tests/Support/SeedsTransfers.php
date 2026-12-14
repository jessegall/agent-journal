<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Commands\CreateProjectTransfer\CreateProjectTransferCommand;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dtos\ListedFolder;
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
        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        return $this->linkOf($project)->key()->get();
    }

    /**
     * A transfer started from the machine's printed file list, its preview not made yet.
     */
    private function transferOf(Project $project, string $machineList): ProjectTransfer
    {
        Bus::fake([PreviewProjectTransfer::class]);

        $data = CreateProjectTransferData::from([
            'direction' => TransferDirection::Send,
            'machineList' => $machineList,
        ]);

        $created = $this->dispatch(new CreateProjectTransferCommand($project->id, $data));

        return $project->fresh()->getTransfer($created->id);
    }

    /**
     * A transfer whose preview sends README, changed on the machine, against the journal's listed files.
     */
    private function previewedTransferOf(Project $project, string $machineList, string $serverList): ProjectTransfer
    {
        $transfer = $this->transferOf($project, $machineList);

        $change = TransferChangeData::from([
            'path' => 'README',
            'type' => TransferChangeType::Changed,
            'bytes' => 4,
            'isTracked' => true,
            'isModeOnly' => false,
        ]);

        $preview = TransferPreviewData::from(['sending' => [$change], 'getting' => [], 'unsupported' => []]);
        $data = UpdateProjectTransferData::previewed(ListedFolder::fromPrinted($serverList), $preview, None::create());

        $this->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));

        return $project->fresh()->getTransfer($transfer->id);
    }
}
