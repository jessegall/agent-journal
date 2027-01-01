<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\CommitExporter;
use Domain\Projects\Dto\CommitExport;
use Domain\Projects\Enums\CommitExportOutcome;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use RuntimeException;

/**
 * Takes a commit out of the project's kept Git objects, in the file transfer container without a network.
 */
final readonly class StoreCommitExporter implements CommitExporter
{
    private const int SECONDS_LIMIT = 120;

    private const int WRITABLE_STAGE = 0777;

    /**
     * The most bytes the files of a commit may hold.
     */
    private const int COMMIT_BYTES_LIMIT = 500 * 1024 ** 2;

    private const int COMMIT_FILES_LIMIT = 50_000;

    public function __construct(
        private TransferContainer $container,
        private BundleFiles $bundles,
        private Filesystem $files,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function export(string $projectId, string $commit, string $folder): CommitExport
    {
        $work = $folder.'.'.Str::lower((string) Str::ulid());
        $store = $this->bundles->openStore($projectId);

        $this->files->ensureDirectoryExists($work, self::WRITABLE_STAGE, true);

        $this->files->chmod($work, self::WRITABLE_STAGE);

        $environment = new EnvironmentVariableBag()
            ->with('MODE', 'export-commit')
            ->with('STORE', '/store')
            ->with('COMMIT', $commit)
            ->with('COMMIT_BYTES_LIMIT', (string) self::COMMIT_BYTES_LIMIT)
            ->with('COMMIT_FILES_LIMIT', (string) self::COMMIT_FILES_LIMIT)
            ->with('OUT', '/out');

        try {
            $mounts = [Mount::readOnly($store, '/store'), Mount::writable($work, '/out')];
            $result = $this->container->run($environment, $mounts, self::SECONDS_LIMIT);

            if (! $result->hasExitedWith(0)) {
                throw new RuntimeException("Taking commit {$commit} out of the project failed: ".$result->errors->getOrElse($result->output));
            }

            $export = self::exportOf(trim($result->output));

            if ($export->outcome->is(CommitExportOutcome::Exported)) {
                $this->files->moveDirectory($work, $folder);
            }

            return $export;
        } finally {
            $this->files->deleteDirectory($work);
        }
    }

    /**
     * What the script's last line says.
     */
    private static function exportOf(string $printed): CommitExport
    {
        $line = Str::afterLast($printed, "\n");
        $outcome = CommitExportOutcome::from(Str::before($line, ' '));
        $rest = Str::after($line, ' ');

        return match ($outcome) {
            CommitExportOutcome::Exported => new CommitExport($outcome, (int) $rest),
            CommitExportOutcome::UnsafePath => new CommitExport($outcome, refusedPath: new Some($rest)),
            CommitExportOutcome::MissingCommit, CommitExportOutcome::TooLarge => new CommitExport($outcome),
        };
    }
}
