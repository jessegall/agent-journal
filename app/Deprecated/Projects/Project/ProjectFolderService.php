<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Project;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerfileImage;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Projects\Data\GitObservationReceiptData;
use App\Deprecated\Projects\Data\ProjectCloneReceiptData;
use App\Deprecated\Projects\Data\ProjectFolderReceiptData;
use App\Deprecated\Projects\Dtos\FolderOperation;
use App\Deprecated\Projects\Enums\ProjectFolderOperationType;
use App\Deprecated\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;

/**
 * Connects and prepares exported folders as projects: an export the installation lists becomes a new project with its
 * default environment and a reserved folder, prepared after the change commits by the project manager, which sees only
 * that folder and answers a receipt; connecting it again retries a failed preparation and changes nothing else.
 *
 * @deprecated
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
        private ProjectExportCatalogue $exports,
        private DockerService $docker,
        #[Config('project-exports.manager_dockerfile')]
        private string $dockerfile,
        #[Config('project-exports.manager_seconds')]
        private int $seconds,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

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
    public function observeGit(string $exportId, string $relativePath): GitObservationReceiptData
    {
        $export = $this->exports->find($exportId)->getOrThrow(ProjectFolderRefused::unknownExport($exportId));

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
        $this->docker->buildImage(new DockerfileImage(self::PROJECT_IMAGE, $this->dockerfile));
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

        $output = $this->docker->withTemporaryContainer($start, fn (Container $container): string => $this->waitForClone($observe, $container));

        $hasReceipt = preg_match('/RECEIPT (\{.*\})/', $output, $line) === 1;

        if (! $hasReceipt) {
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

        while ($this->docker->isRunning($containerId) && time() < $deadline) {
            $keepsWatching = $observe($this->docker->recentLogsOf($containerId, 5));

            if (! $keepsWatching) {
                return;
            }

            sleep(1);
        }
    }

    /**
     * Waits for the clone container to exit, watching its progress when asked to.
     */
    private function waitForClone(Closure|null $observe, Container $container): string
    {
        if ($observe === null) {
            $this->docker->waitForExit($container->id, $this->seconds);
        } else {
            $this->observeClone($container->id, $observe);
        }

        return $this->docker->outputOf($container->id);
    }
}
