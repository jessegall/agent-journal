<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Docker\Contracts\DockerService;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\DockerfileImage;
use App\Docker\Dtos\Mount;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\Environment;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * Connects and prepares exported folders as projects: an export the installation lists becomes a new project with its
 * default environment and a reserved folder, prepared after the change commits by the project manager, which sees only
 * that folder and answers a receipt; connecting it again retries a failed preparation and changes nothing else.
 */
final readonly class ProjectFolderService
{
    public const string MANAGER_IMAGE = 'journal-project-manager';

    /**
     * Where the manager's scripts are in its image.
     */
    public const string MANAGER_FOLDER = '/opt/project-manager';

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
        $folder->checkAgain();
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
        $command = [
            self::MANAGER_FOLDER.'/prepare.php',
            $type->value,
            $folderId,
            $operationId,
            (string) $generation,
        ];

        return $this->runManager($command, $source, self::EXPORT, $operationId, ProjectFolderReceiptData::class);
    }

    /**
     * Runs one manager script on the export the daemon holds at the source, mounted at the target, and gives back the
     * receipt it printed.
     *
     * @template TReceipt of Data
     *
     * @param  list<string>  $command
     * @param  class-string<TReceipt>  $receipt
     * @return TReceipt
     *
     * @throws ProjectFolderReceiptMissing when the manager printed no receipt
     */
    public function runManager(
        array $command,
        string $source,
        string $target,
        string $operationId,
        string $receipt,
    ): Data {
        $this->docker->buildImage(new DockerfileImage(self::MANAGER_IMAGE, $this->dockerfile));

        $containerName = 'journal-project-manager-'.strtolower((string) Str::ulid());

        $container = $this->docker->startContainer(new ContainerStart(
            self::MANAGER_IMAGE,
            $containerName,
            $command,
            ['EXPORT_ROOT' => $target],
            mounts: [new Mount($source, $target, false)],
        ));

        $this->docker->waitForExit($container->id, $this->seconds);
        $output = $this->docker->outputOf($container->id);
        $this->docker->removeContainer($container->id);

        if (preg_match('/RECEIPT (\{.*\})/', $output, $line) !== 1) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return $receipt::from($line[1]);
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);
        Environment::createForDefault($project);

        return ProjectFolder::create($project, $export) ?? throw ProjectFolderRefused::exportTaken($export);
    }
}
