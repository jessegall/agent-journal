<?php

declare(strict_types=1);

namespace App\Projects;

use App\Docker\Contracts\DockerService;
use App\Docker\Values\ContainerStart;
use App\Docker\Values\DockerfileImage;
use App\Docker\Values\Mount;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectFolder;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;

/**
 * Connects and prepares exported folders as projects: an export the installation lists becomes a new project with its
 * default environment and a reserved folder, prepared after the change commits by the project manager, which sees only
 * that folder and answers a receipt; connecting it again retries a failed preparation and changes nothing else.
 */
final readonly class ProjectFolderService
{
    public const string MANAGER_IMAGE = 'journal-project-manager';

    private const string EXPORT = '/export';

    public function __construct(
        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        private DockerService $docker,
        #[Config('project-exports.manager_dockerfile')]
        private string $dockerfile,
        #[Config('project-exports.manager_seconds')]
        private int $seconds,
    ) {}

    /**
     * @throws ProjectFolderRefused
     */
    public function connect(string $export, string $label): ProjectFolder
    {
        $this->exports->find($export)->getOrThrow(ProjectFolderRefused::unknownExport($export));
        $folder = ProjectFolder::findOfExport($export) ?? $this->reserve($export, $label);

        if ($folder->isRemoved()) {
            throw ProjectFolderRefused::removed($export);
        }

        $folder->retry();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));

        return $folder;
    }

    /**
     * Runs the operation on the export the daemon holds at the source, for the folder's generation and operation.
     */
    public function run(
        ProjectFolderOperationType $type,
        string $source,
        string $folderId,
        string $operationId,
        int $generation,
    ): ProjectFolderReceiptData {
        $this->docker->buildImage(new DockerfileImage(self::MANAGER_IMAGE, $this->dockerfile));

        $container = $this->docker->startContainer(new ContainerStart(
            self::MANAGER_IMAGE,
            'journal-project-manager-'.strtolower((string) Str::ulid()),
            [$type->value, $folderId, $operationId, (string) $generation],
            mounts: [new Mount($source, self::EXPORT, false)],
        ));

        $this->docker->waitForExit($container->id, $this->seconds);
        $output = $this->docker->outputOf($container->id);
        $this->docker->removeContainer($container->id);

        return self::receiptIn($output, $operationId);
    }

    private static function receiptIn(string $output, string $operationId): ProjectFolderReceiptData
    {
        if (preg_match('/RECEIPT (\{.*\})/', $output, $line) !== 1) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return ProjectFolderReceiptData::from(json_decode($line[1], true, flags: JSON_THROW_ON_ERROR));
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);
        Environment::createForDefault($project);

        return ProjectFolder::create($project, $export) ?? throw ProjectFolderRefused::exportTaken($export);
    }
}
