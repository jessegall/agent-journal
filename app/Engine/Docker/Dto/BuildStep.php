<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Support\BuildTrace;

/**
 * One line of Docker's response to a build: what a step printed, the error that failed the build, or the id of the image
 * it built, which says the build came to its end.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $steps)
 */
final class BuildStep extends JournalDto
{
    /**
     * The id of the line that carries the newer builder's progress.
     */
    private const string TRACE_ID = 'moby.buildkit.trace';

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
     * The build steps Docker reported on one line of its output: what the newer builder's progress message says, the
     * error that failed the build, or the id of the image it built.
     *
     * @param  string  $line
     * @return list<self>
     */
    public static function stepsOf(string $line): array
    {
        $decoded = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        $isTrace = ($decoded['id'] ?? null) === self::TRACE_ID;

        if (! $isTrace) {
            return [
                self::from($decoded),
            ];
        }

        $trace = BuildTrace::of((string) $decoded['aux']);
        $printed = array_map(self::printed(...), $trace->texts);
        $failed = array_map(self::failed(...), $trace->errors);

        return [
            ...$printed,
            ...$failed,
        ];
    }

    /**
     * The step that printed the text.
     */
    private static function printed(string $text): self
    {
        return self::from(['stream' => $text]);
    }

    /**
     * The step that failed with the error.
     */
    private static function failed(string $error): self
    {
        return self::from(['error' => $error]);
    }
}
