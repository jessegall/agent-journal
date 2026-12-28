<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Publishing\Data\PublishedFileData;

/**
 * The selected version of an agent's files, including its locations and digests.
 */
final class PublicationSnapshot extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  string  $digest
     * @param  list<PublishedFileData>  $files
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $digest,
        public readonly array $files,
    ) {}
}
