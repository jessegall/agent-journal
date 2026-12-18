<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;

/**
 * A checked image an assembled agent image takes a folder from: its logical key, the reference Docker holds it under,
 * the folder it brings and the digest Docker gave it.
 */
final class SourceImage extends JournalDto
{
    /**
     * @param  string  $key  its logical key, a full SHA-256
     * @param  string  $reference  the tag or digest Docker holds it under
     * @param  string  $folder  the absolute folder it brings, such as /opt/programs/search-tools
     * @param  string  $digest  the image id Docker gave it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $reference,
        public readonly string $folder,
        public readonly string $digest,
    ) {}

    /**
     * The image Docker holds under the digest, which brings the folder.
     */
    public static function held(string $key, string $folder, string $digest): self
    {
        return new self($key, $digest, $folder, $digest);
    }
}
