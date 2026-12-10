<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Data\ShellPattern;

/**
 * A set of exact command patterns.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ShellPatternSet extends Data
{
    /**
     * @param  list<ShellPattern>  $patterns
     */
    public function __construct(public readonly array $patterns) {}

    public static function of(ShellPattern ...$patterns): self
    {
        return new self(array_values($patterns));
    }

    public function union(self $other): self
    {
        return new self([...$this->patterns, ...$other->patterns]);
    }

    /**
     * @param  list<string>  $argv
     */
    public function matchesAny(array $argv): bool
    {
        return array_any($this->patterns, fn (ShellPattern $pattern) => $pattern->matches($argv));
    }

    public function isWithin(self $other): bool
    {
        $others = $other->wordLists();

        return array_all($this->wordLists(), fn (array $pattern) => in_array($pattern, $others, true));
    }

    /**
     * @return list<list<string>>
     */
    public function wordLists(): array
    {
        return array_map(fn (ShellPattern $pattern) => $pattern->wordList(), $this->patterns);
    }

    /**
     * @param  list<list<string>>  $stored
     */
    public static function ofWordLists(array $stored): self
    {
        return new self(array_map(ShellPattern::ofWords(...), $stored));
    }
}
