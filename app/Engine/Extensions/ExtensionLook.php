<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Reading\ExtensionReader;
use App\Engine\Git\Dto\FetchRun;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Dto\RepositoryRevision;
use App\Engine\Git\Dto\RepositoryVersion;
use App\Engine\Git\Enums\RevisionType;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryFetcher;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Looks at one extension at a link: fetches its files, reads them and checks whether they fit.
 */
final readonly class ExtensionLook
{
    private const string COMMIT_PATTERN = '~^[0-9a-f]{40}$~D';

    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(
        private RepositoryFetcher $fetcher,
        private ExtensionReader $reader,
        private ExtensionFitReader $fit,
    ) {}

    /**
     * What keeps the version the link leads to.
     *
     * @param  RepositoryLink  $link
     * @param  string  $actorId  who reads the repository
     * @param  Option<string>  $version  a tag or a commit; none for the link's own, or else the newest release
     * @param  Option<string>  $accountId  the account to read with, or RemoteSettingsReader::ANYONE
     * @param  Option<FetchRun>  $run  none when nothing stops the fetch
     * @return KeepExtensionVersionCommand
     *
     * @throws RepositoryRefused
     */
    public function lookAt(
        RepositoryLink $link,
        string $actorId,
        Option $version = new None(),
        Option $accountId = new None(),
        Option $run = new None(),
    ): KeepExtensionVersionCommand {
        $revision = $this->revisionOf($link, $actorId, $version, $accountId, $run);
        $fetched = $this->fetcher->filesOf($link->address, $actorId, $revision, $accountId, $run);
        $readAccountId = $accountId->filter(static fn (string $id): bool => $id !== RemoteSettingsReader::ANYONE);
        $reading = $this->reader->read($fetched->files);
        $address = $link->address->webAddress();
        $refusals = $this->fit->refusalsOf($fetched->files, $reading, $address);
        $facts = $reading->facts;

        $package = $facts->package->getOrElse($link->address->fullName());

        $key = ExtensionName::of($package)->map(static fn (ExtensionName $name): string => $name->key)
            ->getOrElse($link->address->name);

        return new KeepExtensionVersionCommand(
            new CreateExtensionData($package, $key, $address, $actorId, $facts->title),
            new CreateExtensionVersionData(
                commit: $fetched->commit,
                version: self::labelOf($fetched->commit, $revision),
                digest: ExtensionFiles::digestOf($fetched->files),
                files: ExtensionFiles::pack($fetched->files),
                facts: $facts,
                refusals: array_map(static fn (ExtensionRefusal $refusal): array => $refusal->stored(), $refusals),
                madeFor: $facts->madeFor,
                readAccountId: $readAccountId,
                readActorId: $readAccountId->map(static fn (): string => $actorId),
                followedBranch: $link->revision
                    ->filter(static fn (RepositoryRevision $found): bool => $found->type === RevisionType::Branch)
                    ->map(static fn (RepositoryRevision $found): string => $found->name),
            ),
        );
    }

    /**
     * The revision to fetch: the one asked for, else that of the link, else the newest release; none for the default
     * branch.
     *
     * @param  RepositoryLink  $link
     * @param  string  $actorId
     * @param  Option<string>  $version
     * @param  Option<string>  $accountId
     * @param  Option<FetchRun>  $run
     * @return Option<RepositoryRevision>
     */
    private function revisionOf(
        RepositoryLink $link,
        string $actorId,
        Option $version = new None(),
        Option $accountId = new None(),
        Option $run = new None(),
    ): Option {
        foreach ($version as $wanted) {
            $type = preg_match(self::COMMIT_PATTERN, $wanted) === 1 ? RevisionType::Commit : RevisionType::Tag;

            return new Some(new RepositoryRevision($type, $wanted));
        }

        if ($link->revision->isDefined()) {
            return $link->revision;
        }

        $release = array_find(
            $this->fetcher->versionsOf($link->address, $actorId, $accountId, $run),
            static fn (RepositoryVersion $found): bool => $found->isRelease(),
        );

        return Option::fromValue($release)->map(
            static fn (RepositoryVersion $found): RepositoryRevision => new RepositoryRevision(
                RevisionType::Tag,
                $found->name,
            ),
        );
    }

    /**
     * The tag, or else the short commit.
     *
     * @param  string  $commit
     * @param  Option<RepositoryRevision>  $revision
     * @return string
     */
    private static function labelOf(string $commit, Option $revision = new None()): string
    {
        return $revision
            ->filter(static fn (RepositoryRevision $found): bool => $found->type === RevisionType::Tag)
            ->map(static fn (RepositoryRevision $found): string => $found->name)
            ->getOrElse(Str::take($commit, self::SHORT_COMMIT_LENGTH));
    }
}
