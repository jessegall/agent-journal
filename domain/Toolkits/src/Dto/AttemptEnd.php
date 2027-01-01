<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\ImageSeal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * How a worker's attempt ended: with the image it made, or stopped, with what was printed last.
 */
final class AttemptEnd extends JournalDto
{
    /**
     * @param  bool  $hasFailedInstall
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $output  the end of what was printed before it stopped
     * @param  Option<string>  $sealDigest  the digest of the image's protected files and settings
     * @param  Option<string>  $sealPaths  the paths that digest was read from, as JSON
     */
    public function __construct(
        public readonly bool $hasFailedInstall = false,
        public readonly Option $imageDigest = new None(),
        public readonly Option $output = new None(),
        public readonly Option $sealDigest = new None(),
        public readonly Option $sealPaths = new None(),
    ) {}

    /**
     * It made its image.
     */
    public static function built(string $imageDigest, ImageSeal $seal): self
    {
        return new self(
            imageDigest: new Some($imageDigest),
            sealDigest: new Some($seal->digest),
            sealPaths: new Some($seal->paths->toJson()),
        );
    }

    /**
     * It made none, because an install failed for good or it was stopped.
     */
    public static function stopped(bool $hasFailedInstall, string $output): self
    {
        return new self($hasFailedInstall, output: new Some($output));
    }
}
