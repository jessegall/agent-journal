<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\CleanProbeFolder;
use App\Accounts\Routines\Actions\Data\PrepareProbeFolder;
use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\Data\ProbePlan;
use App\Accounts\Routines\ProbeFolder;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Projects\Project\ProjectFolderService;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use Illuminate\Container\Attributes\Config;

final readonly class HandlePrepareProbeFolder
{
    public function __construct(
        private FileService $files,
        #[Config('journal.accounts.root')]
        private string $accounts,
    ) {}

    public function run(PrepareProbeFolder $action, ActionIdentity $identity): ActionResult
    {
        $folder = ProbeFolder::for($action->probe);
        $this->files->makeFolder($folder, Permission::Open);
        $start = $this->startFor($action->probe, $folder);
        $stored = StoredContainerStart::fromTransport($start, null);
        $plan = ProbePlan::from(['probe' => $action->probe, 'start' => $stored, 'folderEntryId' => $identity->entryId]);
        $cleanup = CleanProbeFolder::from(['probe' => $action->probe]);

        return ActionResult::withUndo($plan, $cleanup);
    }

    private function startFor(ProbeInput $probe, FilePath $folder): ContainerStart
    {
        $source = "{$this->accounts}/{$folder->relative}";
        $name = "journal-agent-user-{$probe->attemptId}";

        return new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            $name,
            ['-r', 'touch("/probe/owner");'],
            mounts: [new Mount($source, '/probe', false)],
            labels: ['journal.uid-probe' => $probe->attemptId],
        );
    }
}
