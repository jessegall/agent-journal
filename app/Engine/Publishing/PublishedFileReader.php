<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Models\AgentPublication;
use PhpOption\Option;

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
        return AgentPublication::query()->ofActor($actorId)->option()->flatMap(self::selectedDigestOf(...));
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
