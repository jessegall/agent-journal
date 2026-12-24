<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Support\PathPattern;

/**
 * Which files a check reads: those that fit a pattern of each list it is narrowed to.
 */
final readonly class FilesToCheck
{
    /**
     * @param  list<list<string>>  $limits
     */
    private function __construct(public array $limits) {}

    /**
     * Every file.
     */
    public static function every(): self
    {
        return new self([]);
    }

    /**
     * The same files, without those that fit none of the patterns; no pattern leaves them all.
     *
     * @param  list<string>  $patterns
     * @return self
     */
    public function narrowedTo(array $patterns): self
    {
        if ($patterns === []) {
            return $this;
        }

        return new self([...$this->limits, $patterns]);
    }

    /**
     * Whether the check reads the file at the path.
     */
    public function holds(string $path): bool
    {
        return array_all($this->limits, self::hasMatch(?, $path));
    }

    /**
     * Whether one of the patterns fits the path.
     *
     * @param  list<string>  $patterns
     * @param  string  $path
     * @return bool
     */
    private static function hasMatch(array $patterns, string $path): bool
    {
        return array_any($patterns, static fn (string $pattern): bool => new PathPattern($pattern)->matches($path));
    }
}
