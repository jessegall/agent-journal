<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Models\ProgramImage;
use Carbon\CarbonImmutable;

/**
 * One change to the inventory of built images: what it does, the image's key, machine, platform and installation, its
 * private tag, the generation and owner the change was made by, until when it holds, and what Docker reported.
 */
final class ImageChange extends JournalDto
{
    /**
     * @param  ImageOperation  $operation
     * @param  string  $installation
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $key  the image's logical key
     * @param  int  $generation  the generation of the reservation the change was made under
     * @param  CarbonImmutable  $expiresAt  until when a reservation or a hold lasts
     * @param  Option<string>  $imageDigest  the id Docker gave the image, once inspected
     * @param  Option<string>  $useKey  the use a hold is for
     * @param  Option<string>  $ownerHash  the hash of the secret of whoever reserved it; none for a change by no owner
     * @param  Option<string>  $tag  the private tag Docker holds the image under; none for a key lookup
     */
    public function __construct(
        public readonly ImageOperation $operation,
        public readonly string $installation,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $key,
        public readonly int $generation,
        public readonly CarbonImmutable $expiresAt,
        public readonly Option $imageDigest,
        public readonly Option $useKey,
        public readonly Option $ownerHash = new None(),
        public readonly Option $tag = new None(),
    ) {}

    /**
     * The change that records that Docker holds the image's tag no more.
     */
    public static function removalOf(ProgramImage $image): self
    {
        return self::from([
            'operation' => ImageOperation::StampRemoval,
            'installation' => $image->installation,
            'machine' => $image->machine,
            'platform' => $image->platform,
            'key' => $image->content_key,
            'tag' => $image->private_tag,
            'generation' => $image->generation,
            'expiresAt' => CarbonImmutable::now(),
            'imageDigest' => $image->image_digest,
            'useKey' => null,
        ]);
    }

    /**
     * The change that retires the image of the tag, on the same key.
     */
    public function retiring(string $tag): self
    {
        return clone ($this, ['operation' => ImageOperation::Retire, 'tag' => new Some($tag)]);
    }
}
