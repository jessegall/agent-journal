<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Data\ProbePlan;
use App\Accounts\Routines\ProbeFolder;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Projects\Project\ProjectFolderService;
use App\Support\Files\Contracts\FileService;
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
        $source = "{$this->accounts}/{$folder->relative}";
        $name = "journal-agent-user-{$action->probe->attemptId}";
        $start = new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            $name,
            ['-r', 'touch("/probe/owner");'],
            mounts: [new Mount($source, '/probe', false)],
            labels: ['journal.uid-probe' => $action->probe->attemptId],
        );
        $stored = StoredContainerStart::fromTransport($start, null);
        $plan = ProbePlan::from(['probe' => $action->probe, 'start' => $stored, 'folderEntryId' => $identity->entryId]);
        $cleanup = CleanProbeFolder::from(['probe' => $action->probe]);

        return ActionResult::withUndo($plan, $cleanup);
    }
}
