<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Models\AgentPublication;

/**
 * Reads the files of the version an agent has in use, as its program reads them.
 */
final readonly class PublishedFileReader
{
    public function __construct(private FilePublisher $publisher) {}

    /**
     * Whether the agent has a version of its files in use.
     */
    public function hasVersionInUse(string $actorId): bool
    {
        return $this->digestInUse($actorId)->isDefined();
    }

    /**
     * The ids of the agents that have a version of their files in use.
     *
     * @return list<string>
     */
    public function actorIdsWithVersionInUse(): array
    {
        return AgentPublication::query()->inUse()->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * The files of the agent's version in use; none without one.
     *
     * @param  string  $actorId
     * @return list<PublishedFileData>
     */
    public function filesInUse(string $actorId): array
    {
        $publication = AgentPublication::query()->forActor($actorId)->option();

        return $publication->map(self::filesInUseOf(...))->getOrElse([]);
    }

    /**
     * The files of the agent's version in use, read once; none before it has one.
     *
     * @param  string  $actorId
     * @return Option<list<PublishedFileData>>
     */
    public function snapshotInUse(string $actorId): Option
    {
        return AgentPublication::query()->forActor($actorId)->option()->flatMap(self::snapshotOf(...));
    }

    /**
     * The text of the file at the path in the agent's version in use; none without that file or a version in use.
     *
     * @param  string  $actorId
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    public function read(string $actorId, PublicationPath $path): Option
    {
        foreach ($this->digestInUse($actorId) as $digest) {
            return $this->publisher->read($actorId, $digest, $path->relative);
        }

        return Option::fromValue(null);
    }

    /**
     * The digest of the agent's version in use.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function digestInUse(string $actorId): Option
    {
        return AgentPublication::query()->forActor($actorId)->option()->flatMap(self::selectedDigestOf(...));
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
