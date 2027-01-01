<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\ImageListing;
use Illuminate\Support\Str;

/**
 * The images the compose files of a project name, each as a pattern where a * stands for what a variable fills in.
 */
final class ComposeImages extends JournalDto
{
    /**
     * @param  list<string>  $patterns
     */
    public function __construct(public readonly array $patterns) {}

    /**
     * Whether one of the names of the image is one the files name.
     */
    public function isNamed(ImageListing $image): bool
    {
        return array_any(
            $image->names(),
            fn (string $name): bool => Str::is($this->patterns, self::shortNameOf($name)),
        );
    }

    /**
     * The name without the registry and folder Docker leaves out of the names it lists.
     */
    public static function shortNameOf(string $name): string
    {
        return Str::chopStart(Str::chopStart($name, 'docker.io/'), 'library/');
    }
}
