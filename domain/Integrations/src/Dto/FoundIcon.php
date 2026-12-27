<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Enums\ImageType;

/**
 * The icon a service shows, as it was read from the site of its host.
 */
final class FoundIcon extends JournalDto
{
    /**
     * @param  string  $host
     * @param  ImageType  $type
     * @param  string  $content  the image, encoded as text
     */
    private function __construct(
        public readonly string $host,
        public readonly ImageType $type,
        public readonly string $content,
    ) {}

    /**
     * The icon with the bytes of its image.
     */
    public static function ofImage(string $host, ImageType $type, string $bytes): self
    {
        return new self($host, $type, base64_encode($bytes));
    }
}
