<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * How far an agent's own copy of a project lies behind the branch it was made from.
 */
final class CopyLagData extends JournalData
{
    /**
     * @param  string  $base  the branch the copy was made from
     * @param  string  $commit  the commit that branch stands on, in short
     * @param  int  $commits  how many commits of it the copy misses
     * @param  list<string>  $files  the files both sides changed since the copy was made, the first ones when there are many
     */
    public function __construct(
        public readonly string $base,
        public readonly string $commit,
        public readonly int $commits,
        public readonly array $files,
    ) {}

    /**
     * The lag as a hook tells it; none when it tells none, or not in full.
     *
     * @param  mixed  $told
     * @return Option<self>
     */
    public static function ofHook(mixed $told): Option
    {
        $isWhole = is_array($told)
            && is_string($told['base'] ?? null)
            && is_string($told['commit'] ?? null)
            && is_int($told['commits'] ?? null)
            && is_array($told['files'] ?? null);

        return Option::when($isWhole, static fn (): self => new self(
            $told['base'],
            $told['commit'],
            $told['commits'],
            array_values(array_filter($told['files'], is_string(...))),
        ));
    }

    /**
     * Whether the copy misses commits.
     */
    public function isBehind(): bool
    {
        return $this->commits > 0;
    }

    /**
     * Whether both sides changed other files than the other lag says.
     */
    public function sharesOtherFilesThan(self $other): bool
    {
        return array_diff($this->files, $other->files) !== [];
    }
}
