<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Options\Option;
use App\Engine\Publishing;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\PublicationPath;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the files of the version an agent has in use, as its driver reads them.
 */
#[Bind(Publishing\PublishedFileReader::class)]
interface PublishedFileReader
{
    /**
     * The ids of the agents that have a version of their files in use.
     *
     * @return list<string>
     */
    public function actorIdsWithVersionInUse(): array;

    /**
     * The files of the agent's version in use; none without one.
     *
     * @param  string  $actorId
     * @return list<PublishedFileData>
     */
    public function filesInUse(string $actorId): array;

    /**
     * The files of the agent's version in use, read once; none before it has one.
     *
     * @param  string  $actorId
     * @return Option<list<PublishedFileData>>
     */
    public function snapshotInUse(string $actorId): Option;

    /**
     * The text of the file at the path in the agent's version in use; none without that file or a version in use.
     *
     * @param  string  $actorId
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    public function read(string $actorId, PublicationPath $path): Option;
}
