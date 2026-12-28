<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\States\Contracts\CurrentWalk;
use Override;

/**
 * Reads the files of the version an agent has in use, as its driver reads them. The states of one walk read which version
 * that is once.
 */
final readonly class PublishedFileReader implements Contracts\PublishedFileReader
{
    public function __construct(private FilePublisher $publisher, private CurrentWalk $walk) {}

    /**
     * Whether the agent has a version of its files in use.
     */
    public function hasVersionInUse(string $actorId): bool
    {
        return $this->digestInUse($actorId)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithVersionInUse(): array
    {
        return AgentPublication::query()->inUse()->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesInUse(string $actorId): array
    {
        return $this->publicationOf($actorId)->map(self::filesInUseOf(...))->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function snapshotInUse(string $actorId): Option
    {
        return $this->publicationOf($actorId)->flatMap(self::snapshotOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $actorId, PublicationPath $path): Option
    {
        return $this->digestInUse($actorId)->flatMap($this->readIn($actorId, ?, $path));
    }

    /**
     * The text of the file at the path in the agent's version with the digest; none without that file.
     *
     * @param  string  $actorId
     * @param  string  $digest
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    public function readIn(string $actorId, string $digest, PublicationPath $path): Option
    {
        return $this->publisher->read($actorId, $digest, $path->relative);
    }

    /**
     * The digest of the agent's version in use.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function digestInUse(string $actorId): Option
    {
        return $this->publicationOf($actorId)->flatMap(self::selectedDigestOf(...));
    }

    /**
     * The publication of the agent; none for one whose files were never made.
     *
     * @param  string  $actorId
     * @return Option<AgentPublication>
     */
    private function publicationOf(string $actorId): Option
    {
        return $this->walk->remember(
            "publication:{$actorId}",
            static fn (): Option => AgentPublication::query()->forActor($actorId)->option(),
        );
    }

    /**
     * The files of the publication's version in use.
     *
     * @param  AgentPublication  $publication
     * @return list<PublishedFileData>
     */
    private static function filesInUseOf(AgentPublication $publication): array
    {
        return $publication->filesInUse();
    }

    /**
     * The files of the publication's version in use; none before the first delivery.
     *
     * @param  AgentPublication  $publication
     * @return Option<list<PublishedFileData>>
     */
    private static function snapshotOf(AgentPublication $publication): Option
    {
        return $publication->filesOfVersionInUse();
    }

    /**
     * The digest of the publication's version in use.
     *
     * @param  AgentPublication  $publication
     * @return Option<string>
     */
    private static function selectedDigestOf(AgentPublication $publication): Option
    {
        return $publication->selectedDigest();
    }
}
