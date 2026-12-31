<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Psr\Log\LoggerInterface;

/**
 * Reads the repository at a remote address, over the network and with the sign-in of who reads it: its files into a
 * volume, or the names of its branches.
 */
final readonly class RemoteRepositoryReader
{
    private const int CLONE_SECONDS_LIMIT = 600;

    private const int BRANCHES_SECONDS_LIMIT = 60;

    public function __construct(
        private TransferContainer $container,
        private RemoteSettingsReader $remotes,
        private LoggerInterface $log,
    ) {}

    /**
     * Whether the volume became a clone of the remote on the branch at the commit, or an empty repository when there is
     * no remote.
     *
     * @param  string  $volume
     * @param  bool  $isPushable  whether a plain push from the clone reaches the remote
     * @param  Option<string>  $remote
     * @param  Option<string>  $commit
     * @param  Option<string>  $branch  the remote's default branch when none is given
     * @param  Option<string>  $readerId  who reads the remote; a public one alone when nobody is given
     * @return bool
     */
    public function cloneInto(
        string $volume,
        bool $isPushable,
        Option $remote = new None(),
        Option $commit = new None(),
        Option $branch = new None(),
        Option $readerId = new None(),
    ): bool {
        $environment = self::cloneEnvironmentOf($remote, $commit, $branch);

        if (! $isPushable) {
            $environment = $environment->with('WITHOUT_PUSH', 'yes');
        }

        $mount = Mount::writable($volume, TransferContainer::TARGET_FOLDER);

        foreach ($remote as $address) {
            foreach ($readerId as $actorId) {
                $environment = $environment->merge($this->remotes->environmentForRemote($address, $actorId));
            }
        }

        $result = $this->container->runWithNetwork($environment, [$mount], self::CLONE_SECONDS_LIMIT);

        if (! $result->hasExitedWith(0)) {
            $this->logFailedClone($result);
        }

        return $result->hasExitedWith(0);
    }

    /**
     * Writes the last line of what went wrong in the system log.
     */
    private function logFailedClone(ContainerResult $result): void
    {
        $said = $result->errors
            ->map(trim(...))
            ->filter(filled(...))
            ->getOrCall(static fn (): string => trim($result->output));

        $lines = explode("\n", $said);

        $this->log->error('A repository could not be made: '.$lines[count($lines) - 1]);
    }

    /**
     * The branches of the remote, its default branch first, read over the same network as a clone, as the actor may read
     * it; none when it could not be read.
     *
     * @param  string  $remote
     * @param  string  $readerId
     * @return Option<list<string>>
     */
    public function branchesOf(string $remote, string $readerId): Option
    {
        $environment = $this->remotes->environmentForRemote($remote, $readerId)
            ->with('MODE', 'branches')
            ->with('REMOTE', $remote);

        $result = $this->container->runWithNetwork($environment, [], self::BRANCHES_SECONDS_LIMIT);

        $lines = preg_split('/\R/', $result->output, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return Option::when($result->hasExitedWith(0), $lines);
    }

    /**
     * What a clone is made from; each part that is not given is left to the script.
     *
     * @param  Option<string>  $remote
     * @param  Option<string>  $commit
     * @param  Option<string>  $branch
     * @return EnvironmentVariableBag
     */
    private static function cloneEnvironmentOf(
        Option $remote = new None(),
        Option $commit = new None(),
        Option $branch = new None(),
    ): EnvironmentVariableBag {
        $environment = new EnvironmentVariableBag()->with('MODE', 'clone')->with('TARGET', TransferContainer::TARGET_FOLDER);

        foreach ($remote as $address) {
            $environment = $environment->with('REMOTE', $address);
        }

        foreach ($commit as $sha) {
            $environment = $environment->with('COMMIT', $sha);
        }

        foreach ($branch as $name) {
            $environment = $environment->with('BRANCH', $name);
        }

        return $environment;
    }
}
