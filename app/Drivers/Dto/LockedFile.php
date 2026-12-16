<?php

declare(strict_types=1);

namespace App\Drivers\Dto;

use App\Engine\Data\JournalDto;

/**
 * A file an agent image needs, as its lock names it: where to download it, the name it gets in the build folder and the
 * digest its bytes must have.
 */
final class LockedFile extends JournalDto
{
    /**
     * @param  string  $url
     * @param  string  $path  where it lies in the build folder, such as debs/jq_1.6_arm64.deb
     * @param  string  $algorithm  sha256 or sha512
     * @param  string  $digest  the digest of its bytes, in hexadecimal
     */
    public function __construct(
        public readonly string $url,
        public readonly string $path,
        public readonly string $algorithm,
        public readonly string $digest,
    ) {}

    /**
     * The file at the address, its path in the build folder and the digest of the algorithm its bytes must have.
     */
    public static function of(string $url, string $path, string $algorithm, string $digest): self
    {
        return new self($url, $path, $algorithm, $digest);
    }

    /**
     * Whether the bytes of a file have the digest the lock names, given their digest in hexadecimal.
     */
    public function hasDigest(string $digest): bool
    {
        return hash_equals($this->digest, $digest);
    }
}
