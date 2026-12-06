<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Docker\ContainerStarter;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\DockerfileImage;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentContainerService;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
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
use Closure;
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
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,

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
     * Clones a repository into the empty managed folder the daemon holds at the source, the clone's address, header and
     * origin given in the environment of the manager alone.
     *
     * @param  array<string, string>  $environment
     * @param  Closure(string): bool  $observe
     */
    public function cloneInto(
        string $source,
        string $operationId,
        array $environment,
        Closure $observe,
    ): ProjectCloneReceiptData {
        $command = [
            self::PROJECT_SCRIPT_FOLDER.'/clone.php',
            $operationId,
        ];

        $hosts = [AgentContainerService::JOURNAL_HOST => $this->journalAddress];

        return $this->runProjectCommand(
            $command,
            $source,
            self::EXPORT,
            $operationId,
            ProjectCloneReceiptData::class,
            $environment,
            $hosts,
            $observe,
        );
    }

    /**
     * Reads, never changing it, the Git commit and branch of the folder's export, or of the checkout at the relative
     * path inside it.
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     * @throws ProjectFolderReceiptMissing when the manager printed no receipt
     */
    public function observeGit(ProjectFolder $folder, string $relativePath): GitObservationReceiptData
    {
        $export = $this->exports->find($folder->export_id)->getOrThrow(
            ProjectFolderRefused::unknownExport($folder->export_id),
        );

        $operationId = (string) Str::ulid();

        $command = [
            self::PROJECT_SCRIPT_FOLDER.'/observe.php',
            $operationId,
            $relativePath,
        ];

        return $this->runProjectCommand(
            $command,
            $export->daemonPath,
            $export->hostPath,
            $operationId,
            GitObservationReceiptData::class,
        );
    }

    /**
     * Builds the folder manager's image, so it is ready before a folder is first prepared; an unchanged image comes
     * from the build cache.
     */
    public function buildProjectImage(): void
    {
        $this->docker->buildImage($this->managerImage());
    }

    public function managerImage(): DockerfileImage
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
     * @param  Closure(string): bool|null  $observe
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
        Closure|null $observe = null,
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

        $output = $this->containers->runTemporary($start, fn (Container $container): string => $this->waitForClone($observe, $container));

        if (preg_match('/RECEIPT (\{.*\})/', $output, $line) !== 1) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return $receipt::from($line[1]);
    }

    /**
     * @param  Closure(string): bool  $observe
     */
    private function observeClone(string $containerId, Closure $observe): void
    {
        $deadline = time() + $this->seconds;

        while ($this->docker->inspectContainer($containerId)->isRunning() && time() < $deadline) {
            if (! $observe($this->docker->recentLogs($containerId, 5))) {
                return;
            }

            sleep(1);
        }
    }

    private function reserve(string $export, string $label): ProjectFolder
    {
        $project = Project::create("folder-{$export}-".Str::lower(Str::random(6)), $label);

        return ProjectFolder::create($project, $export) ?? throw ProjectFolderRefused::exportTaken($export);
    }

    /**
     * Waits for the clone container to exit, watching its progress when asked to.
     */
    private function waitForClone(Closure|null $observe, Container $container): string
    {
        if ($observe === null) {
            $this->docker->waitForContainer($container->id, $this->seconds);
        } else {
            $this->observeClone($container->id, $observe);
        }

        return $this->docker->containerLogs($container->id);
    }
}
