<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Docker\ContainerStarter;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\DockerfileImage;
use App\Docker\Dtos\Mount;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Dtos\FolderOperation;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Resolver;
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
    public const string PROJECT_IMAGE = 'journal-project-manager';

    /**
     * Where the manager's scripts are in its image.
     */
    public const string PROJECT_SCRIPT_FOLDER = '/opt/project-manager';

    private const string EXPORT = '/export';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectFolderResolver $folder,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        private DockerApi $docker,
        private ContainerStarter $containers,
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
        $folder = $this->folder->forExport($export)->optional()->resolve()->getOrCall(fn () => $this->reserve($export, $label));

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
        FolderOperation $operation,
    ): ProjectFolderReceiptData {
        $command = [
            self::PROJECT_SCRIPT_FOLDER.'/prepare.php',
            $type->value,
            $operation->folderId,
            $operation->operationId,
            (string) $operation->generation,
        ];

        $operationId = $operation->operationId;

        return $this->runProjectCommand($command, $source, self::EXPORT, $operationId, ProjectFolderReceiptData::class);
    }

    /**
     * Builds the folder manager's image, so it is ready before a folder is first prepared; an unchanged image comes
     * from the build cache.
     */
    public function buildProjectImage(): void
    {
        $this->docker->buildImage($this->folderImage());
    }

    public function folderImage(): DockerfileImage
    {
        return new DockerfileImage(self::PROJECT_IMAGE, $this->dockerfile);
    }

    /**
     * Runs one manager script on the export the daemon holds at the source, mounted at the target, and gives back the
     * receipt it printed.
     *
     * @template TReceipt of Data
     *
     * @param  list<string>  $command
     * @param  class-string<TReceipt>  $receipt
     * @param  array<string, string>  $environment
     * @param  array<string, string>  $hosts
     * @return TReceipt
     *
     * @throws ProjectFolderReceiptMissing when the manager printed no receipt
     */
    public function runProjectCommand(
        array $command,
        string $source,
        string $target,
        string $operationId,
        string $receipt,
        array $environment = [],
        array $hosts = [],
    ): Data {
        $this->buildProjectImage();

        $containerName = 'journal-project-manager-'.strtolower((string) Str::ulid());

        $start = new ContainerStart(
            self::PROJECT_IMAGE,
            $containerName,
            $command,
            ['EXPORT_ROOT' => $target, ...$environment],
            $hosts,
            mounts: [new Mount($source, $target, false)],
        );

        $output = $this->containers->runTemporary($start, $this->readAfterExit(...));

        $hasReceipt = preg_match('/RECEIPT (\{.*\})/', $output, $line) === 1;

        if (! $hasReceipt) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return $receipt::from($line[1]);
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);

        return ProjectFolder::create($project, $export) ?? throw ProjectFolderRefused::exportTaken($export);
    }

    private function readAfterExit(Container $container): string
    {
        $this->docker->waitForContainer($container->id, $this->seconds);

        return $this->docker->containerLogs($container->id);
    }
}
