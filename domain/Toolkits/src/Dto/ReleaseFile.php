<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One release file an install step takes on one platform: where the download comes from and its SHA-256, the file taken
 * from it with its own SHA-256, and its name in the step's build folder. Without a file taken, the download goes in
 * whole.
 */
final class ReleaseFile extends JournalDto
{
    /**
     * @param  string  $platform
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $target
     * @param  bool  $isFromUser  whether a user gave the link, so it is fetched from a public address only
     * @param  Option<string>  $member  the path of the file in the download; none for a whole download
     * @param  Option<string>  $memberSha256  the SHA-256 of that file; none for a whole download
     */
    public function __construct(
        public readonly string $platform,
        public readonly string $url,
        public readonly string $sha256,
        public readonly string $target,
        public readonly bool $isFromUser = false,
        public readonly Option $member = new None(),
        public readonly Option $memberSha256 = new None(),
    ) {}
}
