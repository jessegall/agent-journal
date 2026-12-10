<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use Domain\Tasks\Dtos\TaskBriefLocation;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The brief from the excerpt a search found on, or that the excerpt is gone because the brief changed since.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskBriefExcerpt extends Data
{
    private const int CHARACTERS = 2000;

    public function __construct(
        public readonly string|Optional $text,
        public readonly bool $isGone,
    ) {}

    /**
     * The excerpt of a brief that still holds the part asked for.
     */
    public static function of(string $text): self
    {
        return new self($text, false);
    }

    /**
     * The excerpt of a brief at a location a search found, or that it is gone when the brief changed there.
     */
    public static function at(TaskBriefLocation $location, string $brief, int $revision): self
    {
        if (! $location->isOpenIn($brief, $revision)) {
            return self::gone();
        }

        return self::of($location->excerptOf($brief, $revision, self::CHARACTERS));
    }

    /**
     * The part asked for is no longer in the brief, so there is no text to show.
     */
    public static function gone(): self
    {
        return new self(Optional::create(), true);
    }
}
