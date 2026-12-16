<?php

declare(strict_types=1);

namespace App\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;

/**
 * What one image is made of before it is built: its logical key, the inputs the key was computed from, the parts it
 * copies from, and the image whose context the builder wrote.
 */
final class ImagePlan extends JournalDto
{
    /**
     * @param  string  $key  the logical key, a full SHA-256
     * @param  array<string, mixed>  $inputs  the canonical inputs the key was computed from
     * @param  list<ImagePart>  $parts
     * @param  DockerImage  $image
     */
    public function __construct(
        public readonly string $key,
        public readonly array $inputs,
        public readonly array $parts,
        public readonly DockerImage $image,
    ) {}
}
