<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Exceptions\ImageBuildFailed;

/**
 * One line of Docker's response to a build: what a step printed, the error that failed the build, or the id of the image
 * it built, which says the build came to its end.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $steps)
 */
final class BuildStep extends JournalDto
{
    /**
     * @param  string|null  $stream  what a step printed
     * @param  string|null  $error
     * @param  array{ID?: string}|null  $aux  the id of the image built, on the line that ends the build
     */
    public function __construct(
        public readonly string|null $stream = null,
        public readonly string|null $error = null,
        public readonly array|null $aux = null,
    ) {}

    /**
     * Throws when Docker reported an error for this step.
     *
     * @param  DockerImage  $image
     *
     * @throws ImageBuildFailed when Docker reported this step's error
     */
    public function assertSucceeded(DockerImage $image): void
    {
        if ($this->error !== null) {
            throw ImageBuildFailed::of($image->name(), $this->error);
        }
    }

    /**
     * Whether this line ends the build with the id of the image it built.
     */
    public function isCompletion(): bool
    {
        return isset($this->aux['ID']);
    }

    /**
     * The build step Docker reported on one line of its output.
     */
    public static function fromLine(string $line): self
    {
        return self::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
    }
}
