<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;

/**
 * What one image is made of before it is built: its logical key, the folder it brings, the checked parts it copies
 * from, and the recipe whose context the builder wrote.
 */
final class ImagePlan extends JournalDto
{
    /**
     * @param  string  $key  the logical key, a full SHA-256
     * @param  string  $directory  the absolute folder the image brings; / for a whole provider image
     * @param  list<ImagePart>  $parts  the checked images it copies from, each verified before and after the build
     * @param  DockerImage  $recipe  the recipe whose context the builder wrote, built under a private tag
     */
    public function __construct(
        public readonly string $key,
        public readonly string $directory,
        public readonly array $parts,
        public readonly DockerImage $recipe,
    ) {}

    /**
     * The plan of an image: its key, the folder it fills, the images it is made from and its recipe.
     *
     * @param  string  $key
     * @param  string  $directory
     * @param  list<ImagePart>  $parts
     * @param  DockerImage  $recipe
     * @return self
     */
    public static function of(string $key, string $directory, array $parts, DockerImage $recipe): self
    {
        return new self($key, $directory, $parts, $recipe);
    }
}
