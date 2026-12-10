<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Project;

use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Projects\Contracts\ProjectCheckoutStore as ProjectCheckoutsContract;
use App\Deprecated\Projects\Data\ProjectCloneReceiptData;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use Closure;
use SensitiveParameter;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Projects\Project\ProjectFolderService;

/**
 * The managed project folders as the agent daemon holds them, and clones into them run by the folder manager.
 *
 * @deprecated
 */
final readonly class ProjectCheckoutStore implements ProjectCheckoutsContract
{
    public function __construct(private ProjectExportCatalogue $exports, private ProjectFolderService $folders) {}

    public function isBound(string $exportId): bool
    {
        return $this->exports->find($exportId)->isDefined();
    }

    /**
     * @param  Closure(string): bool  $observe
     *
     * @throws ProjectFolderRefused when the daemon holds no folder of the export id
     */
    public function cloneInto(
        string $exportId,
        string $operationId,
        string $journalPath,
        #[SensitiveParameter]
        string $authorization,
        string $originUrl,
        Closure $observe,
    ): ProjectCloneReceiptData {
        $export = $this->exports->find($exportId)->getOrThrow(ProjectFolderRefused::unknownExport($exportId));
        $cloneUrl = AgentContainerService::JOURNAL_URL.$journalPath;

        $environment = [
            'CLONE_URL' => $cloneUrl,
            'CLONE_AUTHORIZATION' => $authorization,
            'ORIGIN_URL' => $originUrl,
        ];

        return $this->folders->cloneInto($export->daemonPath, $operationId, $environment, $observe);
    }
}
