<?php

declare(strict_types=1);

namespace App\Projects;

use App\Docker\Contracts\DockerService;
use App\Docker\Values\ContainerStart;
use App\Docker\Values\DockerfileImage;
use App\Docker\Values\Mount;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * Runs the project manager on one exported folder in the agent daemon: it sees only that folder, prepares it or reads
 * it back, and answers a receipt; a lost answer is recovered by reading the folder back with the same operation.
 */
final readonly class ProjectFolderManagerService
{
    public const string IMAGE = 'journal-project-manager';

    private const string EXPORT = '/export';

    public function __construct(
        private DockerService $docker,
        #[Config('project-exports.manager_dockerfile')]
        private string $dockerfile,
        #[Config('project-exports.manager_seconds')]
        private int $seconds,
    ) {}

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
        $this->docker->buildImage(new DockerfileImage(self::IMAGE, $this->dockerfile));

        $container = $this->docker->startContainer(new ContainerStart(
            self::IMAGE,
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
}
