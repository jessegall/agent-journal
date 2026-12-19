<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Support\BuildTrace;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ExternalId;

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
     * @param  Option<string>  $stream  what a step printed
     * @param  Option<string>  $error
     * @param  Option<array{ID?: string}|string>  $aux  the id of the image built, on the line that ends the build, or the newer
     *                                                  builder's progress as it encoded it
     * @param  Option<string>  $id  what the line is about, such as the newer builder's progress
     */
    public function __construct(
        public readonly Option $stream = new None(),
        public readonly Option $error = new None(),
        public readonly Option $aux = new None(),
        #[ExternalId('Docker')]
        public readonly Option $id = new None(),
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
        if ($this->error->isDefined()) {
            throw ImageBuildFailed::of($image->name(), $this->error->get());
        }
    }

    /**
     * Whether this line ends the build with the id of the image it built.
     */
    public function isCompletion(): bool
    {
        return $this->aux->filter(static fn (array|string $aux): bool => is_array($aux) && isset($aux['ID']))->isDefined();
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
        $step = self::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));

        return $step->encodedTrace()
            ->map(self::tracedSteps(...))
            ->getOrElse([$step]);
    }

    /**
     * The newer builder's progress as it encoded it; none on any other line.
     *
     * @return Option<string>
     */
    private function encodedTrace(): Option
    {
        $isTrace = $this->id->select(self::TRACE_ID)->isDefined();
        $encoded = $this->aux->getOrElse([]);

        if ($isTrace && is_string($encoded)) {
            return new Some($encoded);
        }

        return new None();
    }

    /**
     * The steps the newer builder's progress holds: each text printed and each error.
     *
     * @param  string  $encoded
     * @return list<self>
     */
    private static function tracedSteps(string $encoded): array
    {
        $trace = BuildTrace::of($encoded);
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
        return new self(new Some($text));
    }

    /**
     * The step that failed with the error.
     */
    private static function failed(string $error): self
    {
        return new self(error: new Some($error));
    }
}
