<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\Mount;
use Closure;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dtos\CheckoutStart;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Reads where a folder of the agents' Docker starts, or makes a separate copy of it in a volume, in a short-lived container.
 */
final readonly class CheckoutGitRunner
{
    private const string IMAGE = 'journal-checkout';

    private const string DOCKERFILE = 'domain/Projects/resources/checkout/Dockerfile';

    private const string SOURCE_FOLDER = '/source';

    private const string COPY_FOLDER = '/copy';

    private const int SECONDS_LIMIT = 900;

    private const int EXIT_NO_GIT = 3;

    private const int EXIT_NO_COMMIT = 4;

    private const string CHANGED = 'changed ';

    public function __construct(private DockerService $docker, private ShortLivedContainerRunner $containers) {}

    /**
     * The commit and branch the folder or volume holds now.
     */
    public function read(string $source): CheckoutStart
    {
        return $this->run('read', $source, [], [], $this->reportOf(...));
    }

    /**
     * Makes the copy of the source in the volume, on a branch named from the given name, and gives where it starts.
     *
     * @param  string  $source
     * @param  string  $volume
     * @param  string  $branch
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the source has no Git repository or no commit
     */
    public function copy(string $source, string $volume, string $branch): CheckoutStart
    {
        return $this->run('copy', $source, [
            Mount::writable($volume, self::COPY_FOLDER),
        ], ['BRANCH' => $branch], $this->reportOf(...));
    }

    /**
     * The files of the folder or volume that changed since its last commit, new ones included, by their paths in it.
     *
     * @param  string  $source
     * @return list<string>
     */
    public function changedFiles(string $source): array
    {
        return $this->run('status', $source, [], [], $this->changesOf(...));
    }

    /**
     * What would be lost with the folder or volume: its changed, new and ignored files, other branches, stash and commits
     * only the reflog still lists.
     */
    public function contentsOf(string $source): StorageContentsData
    {
        return $this->run('contents', $source, [], [], $this->contentsReportOf(...));
    }

    /**
     * The contents the script printed; a refusal when Git failed.
     */
    private function contentsReportOf(Container $container): StorageContentsData
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        if ($exitCode !== 0) {
            throw ProjectRefused::changesUnread();
        }

        return StorageContentsData::fromPrinted($this->docker->outputOf($container->id));
    }

    /**
     * What the report reads of the script run in the mode, with the source mounted read only beside the other mounts.
     *
     * @template TReport
     *
     * @param  string  $mode
     * @param  string  $source
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $environment
     * @param  Closure(Container): TReport  $report
     * @return TReport
     */
    private function run(string $mode, string $source, array $mounts, array $environment, Closure $report): mixed
    {
        return $this->containers->run(self::IMAGE, self::DOCKERFILE, [
            'MODE' => $mode,
            ...$environment,
        ], [
            Mount::readOnly($source, self::SOURCE_FOLDER),
            ...$mounts,
        ], $report);
    }

    /**
     * The changed files the script printed, one per line; a refusal when Git failed.
     *
     * @param  Container  $container
     * @return list<string>
     */
    private function changesOf(Container $container): array
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        if ($exitCode !== 0) {
            throw ProjectRefused::changesUnread();
        }

        $lines = explode("\n", $this->docker->outputOf($container->id));
        $changed = array_filter($lines, static fn (string $line): bool => str_starts_with($line, self::CHANGED));

        $files = array_map(static fn (string $line): string => substr($line, strlen(self::CHANGED)), $changed);

        return array_values($files);
    }

    /**
     * Where the folder starts, as the script printed it; a refusal when it has no Git, no commit, or Git failed.
     */
    private function reportOf(Container $container): CheckoutStart
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        return match ($exitCode) {
            0 => CheckoutStart::fromReport($this->docker->outputOf($container->id)),
            self::EXIT_NO_GIT => throw ProjectRefused::noGit(),
            self::EXIT_NO_COMMIT => throw ProjectRefused::emptyRepository(),
            default => throw ProjectRefused::checkoutNotPrepared(),
        };
    }
}
