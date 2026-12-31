<?php

declare(strict_types=1);

namespace App\Engine\Git;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Git\Dto\FetchedRepository;
use App\Engine\Git\Dto\FetchRun;
use App\Engine\Git\Dto\RepositoryRefs;
use App\Engine\Git\Dto\RepositoryRevision;
use App\Engine\Git\Dto\RepositoryVersion;
use App\Engine\Git\Enums\RevisionType;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * Reads the versions and the files of a repository for an actor, through a container of its own that mounts nothing and
 * runs nothing the repository holds.
 */
final readonly class RepositoryFetcher
{
    private const string IMAGE = 'journal-plugin-git-stage';

    private const string DOCKERFILE = 'app/Engine/Git/resources/git-stage/Dockerfile';

    private const int SECONDS_LIMIT = 120;

    private const int REFS_SECONDS_LIMIT = 30;

    private const string REFS_END = "result\trefs\n";

    private const int FILES_LIMIT = 2000;

    private const int BYTES_LIMIT = 10_485_760;

    /**
     * The room the container has for what it downloads, however large the repository is.
     */
    private const int WORK_MEGABYTES_LIMIT = 128;

    private const string WORK_FOLDER = '/tmp';

    /**
     * The name under which the container reaches the journal.
     */
    private const string JOURNAL_HOST = 'journal';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private RemoteSettingsReader $remotes,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * The versions of the repository, the highest first.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  Option<string>  $accountId  the one account to read with, as RemoteSettingsReader takes it
     * @param  Option<FetchRun>  $run  none when nothing stops the fetch
     * @return list<RepositoryVersion>
     *
     * @throws RepositoryRefused
     */
    public function versionsOf(
        RepositoryAddress $address,
        string $actorId,
        Option $accountId = new None(),
        Option $run = new None(),
    ): array {
        $output = $this->outputOf($address, $actorId, self::tagListing(), accountId: $accountId, run: $run);

        if (! TagListing::isWhole($output)) {
            throw RepositoryRefused::unreachable();
        }

        return self::versionsIn($output);
    }

    /**
     * The newest commit of the branch, or else of the default one, and the versions, without fetching any file.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  Option<string>  $branch
     * @param  Option<string>  $accountId  the one account to read with, as RemoteSettingsReader takes it
     * @return RepositoryRefs
     *
     * @throws RepositoryRefused
     */
    public function newestOf(
        RepositoryAddress $address,
        string $actorId,
        Option $branch = new None(),
        Option $accountId = new None(),
    ): RepositoryRefs {
        $ref = $branch->map(static fn (string $name): string => "refs/heads/{$name}")->getOrElse('HEAD');
        $environment = new EnvironmentVariableBag()->with('LIST_NEWEST', 'yes')->with('BRANCH_REF', $ref);
        $limit = self::REFS_SECONDS_LIMIT;
        $output = $this->outputOf($address, $actorId, $environment, seconds: $limit, accountId: $accountId);

        if (! str_ends_with($output, self::REFS_END)) {
            throw RepositoryRefused::unreachable();
        }

        return new RepositoryRefs(self::commitOf($output, $ref), self::versionsIn($output));
    }

    /**
     * The commit the listing gives for exactly that ref.
     */
    private static function commitOf(string $output, string $ref): string
    {
        $line = array_find(
            explode("\n", $output),
            static fn (string $found): bool => str_ends_with($found, "\t{$ref}"),
        );

        if ($line === null) {
            throw RepositoryRefused::unreachable();
        }

        return Str::before($line, "\t");
    }

    /**
     * The tags of the listing as versions, the highest first.
     *
     * @param  string  $output
     * @return list<RepositoryVersion>
     */
    private static function versionsIn(string $output): array
    {
        $versions = [];

        foreach (TagListing::read($output) as $tag => $commit) {
            $versions[] = new RepositoryVersion(mb_substr($tag, mb_strlen('refs/tags/')), $commit);
        }

        usort($versions, static fn (RepositoryVersion $one, RepositoryVersion $other): int => $one->orderWith($other));

        return $versions;
    }

    /**
     * Whether the versions of the repository can be read with the account.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  Option<string>  $accountId  the one account to read with, as RemoteSettingsReader takes it
     * @param  Option<FetchRun>  $run  none when nothing stops the fetch
     * @return bool
     */
    public function isReadableBy(
        RepositoryAddress $address,
        string $actorId,
        Option $accountId = new None(),
        Option $run = new None(),
    ): bool {
        try {
            $result = $this->resultOf($address, $actorId, self::tagListing(), accountId: $accountId, run: $run);
        } catch (RepositoryRefused) {
            return false;
        }

        return $result->hasExitedWith(0) && TagListing::isWhole($result->output);
    }

    /**
     * The files of one commit: that of the revision, or else the newest of the default branch.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  Option<RepositoryRevision>  $revision
     * @param  Option<string>  $accountId  the one account to read with, as RemoteSettingsReader takes it
     * @param  Option<FetchRun>  $run  none when nothing stops the fetch
     * @return FetchedRepository
     *
     * @throws RepositoryRefused
     */
    public function filesOf(
        RepositoryAddress $address,
        string $actorId,
        Option $revision = new None(),
        Option $accountId = new None(),
        Option $run = new None(),
    ): FetchedRepository {
        $environment = new EnvironmentVariableBag()
            ->with('MODE', 'tree')
            ->with('MAX_FILES', (string) self::FILES_LIMIT)
            ->with('MAX_TOTAL_BYTES', (string) self::BYTES_LIMIT);

        foreach ($revision as $wanted) {
            $environment = self::environmentFor($wanted, $environment);
        }

        return self::fetchedFrom($this->outputOf($address, $actorId, $environment, accountId: $accountId, run: $run));
    }

    /**
     * The settings of a container that lists the versions.
     */
    private static function tagListing(): EnvironmentVariableBag
    {
        return new EnvironmentVariableBag()->with('LIST_TAGS', 'yes');
    }

    /**
     * What the container printed about the repository.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  EnvironmentVariableBag  $environment
     * @param  Option<string>  $accountId
     * @param  Option<FetchRun>  $run
     * @param  int  $seconds
     * @return string
     *
     * @throws RepositoryRefused
     */
    private function outputOf(
        RepositoryAddress $address,
        string $actorId,
        EnvironmentVariableBag $environment,
        int $seconds = self::SECONDS_LIMIT,
        Option $accountId = new None(),
        Option $run = new None(),
    ): string {
        $result = $this->resultOf($address, $actorId, $environment, $seconds, $accountId, $run);

        if (! $result->hasExitedWith(0)) {
            throw RepositoryRefused::unreachable();
        }

        return $result->output;
    }

    /**
     * How the container that reads the repository ended, with the settings Git reads it with for the actor.
     *
     * @param  RepositoryAddress  $address
     * @param  string  $actorId
     * @param  EnvironmentVariableBag  $environment
     * @param  Option<string>  $accountId
     * @param  Option<FetchRun>  $run
     * @param  int  $seconds
     * @return ContainerResult
     *
     * @throws RepositoryRefused when the run is stopped already
     */
    private function resultOf(
        RepositoryAddress $address,
        string $actorId,
        EnvironmentVariableBag $environment,
        int $seconds = self::SECONDS_LIMIT,
        Option $accountId = new None(),
        Option $run = new None(),
    ): ContainerResult {
        $settings = $this->remotes->environmentForRemote($address->webAddress(), $actorId, $accountId);
        $given = $environment->with('REPOSITORY', self::cloneAddressOf($address))->merge($settings);

        $start = ContainerStart::shortLived(self::IMAGE, $given, [])
            ->withScratch(self::WORK_FOLDER, self::WORK_MEGABYTES_LIMIT);

        if ($settings->has('GIT_CONFIG_COUNT')) {
            $start = $start->withHosts([self::JOURNAL_HOST => $this->journalAddress]);
        }

        $container = new ShortLivedContainer($start, $seconds)->builtFrom(self::DOCKERFILE);

        foreach ($run as $stoppable) {
            $container = self::stoppable($container, $stoppable);
        }

        return $this->containers->run($container);
    }

    /**
     * The container of a fetch that can be stopped, under the run's name and followed.
     *
     * @param  ShortLivedContainer  $container
     * @param  FetchRun  $run
     * @return ShortLivedContainer
     *
     * @throws RepositoryRefused when the run is stopped already
     */
    private static function stoppable(ShortLivedContainer $container, FetchRun $run): ShortLivedContainer
    {
        if (! ($run->goesOn)()) {
            throw RepositoryRefused::unreachable();
        }

        return $container->startedAs($container->start->named($run->containerName))->followedBy($run->goesOn);
    }

    /**
     * The address Git reads: with the ending .git, which some servers need, but not where the path marks a repository
     * itself, as such a server refuses it.
     */
    private static function cloneAddressOf(RepositoryAddress $address): string
    {
        if (str_contains($address->fullName(), '/_git/')) {
            return $address->webAddress();
        }

        return $address->webAddress().'.git';
    }

    /**
     * The values that name the revision to Git, so a tag and a branch of one name are told apart.
     */
    private static function environmentFor(
        RepositoryRevision $revision,
        EnvironmentVariableBag $environment,
    ): EnvironmentVariableBag {
        return match ($revision->type) {
            RevisionType::Branch => $environment->with('REVISION', "refs/heads/{$revision->name}"),
            RevisionType::Tag => $environment->with('REVISION', "refs/tags/{$revision->name}"),
            RevisionType::Commit => $environment->with('COMMIT', $revision->name),
        };
    }

    /**
     * The commit and the files the container printed, once it printed that it read them.
     */
    private static function fetchedFrom(string $output): FetchedRepository
    {
        $commit = new None();
        $files = [];
        $result = [];

        foreach (explode("\n", $output) as $line) {
            $fields = explode("\t", $line);

            match ($fields[0]) {
                'commit' => $commit = Option::fromValue($fields[1] ?? null),
                'file' => $files += self::fileIn($fields),
                'result' => $result = $fields,
                default => null,
            };
        }

        return match ($result[1] ?? null) {
            'staged' => new FetchedRepository($commit->getOrThrow(RepositoryRefused::unreachable()), $files),
            'refused' => throw self::refusalOf($result),
            default => throw RepositoryRefused::unreachable(),
        };
    }

    /**
     * The file of a printed line, by its path.
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    private static function fileIn(array $fields): array
    {
        if (! isset($fields[1], $fields[2])) {
            throw RepositoryRefused::unreachable();
        }

        return [$fields[1] => self::bytesOf($fields[2])];
    }

    /**
     * The bytes of a printed file.
     */
    private static function bytesOf(string $encoded): string
    {
        $bytes = base64_decode($encoded, true);

        if ($bytes === false) {
            throw RepositoryRefused::unreachable();
        }

        return $bytes;
    }

    /**
     * The refusal for the reason the container printed, about the path it names.
     *
     * @param  list<string>  $result
     * @return RepositoryRefused
     */
    private static function refusalOf(array $result): RepositoryRefused
    {
        $path = Option::fromValue($result[3] ?? null);

        return match ($result[2] ?? null) {
            'too-large' => RepositoryRefused::tooLarge(),
            'not-a-file' => $path->map(RepositoryRefused::notAFile(...))->getOrElse(RepositoryRefused::unreachable()),
            'unsafe-path' => $path->map(RepositoryRefused::unsafePath(...))->getOrElse(RepositoryRefused::unreachable()),
            default => RepositoryRefused::unreachable(),
        };
    }
}
