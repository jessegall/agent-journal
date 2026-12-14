<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Exceptions\ImageBuildFailed;

/**
 * One line of Docker's response to a build: a step's output, or the error that failed the build.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $steps)
 */
final class BuildStep extends JournalDto
{
    public function __construct(public readonly string|null $error = null) {}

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
     * The build step Docker reported on one line of its output.
     */
    public static function fromLine(string $line): self
    {
        return self::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
    }
}
