<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Present;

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
        #[Present]
        public readonly array $files,
    ) {}

    /**
     * The lag as a hook sent it; none when it sent none, or not in full.
     *
     * @param  mixed  $sent
     * @return Option<self>
     */
    public static function ofHook(mixed $sent): Option
    {
        $isWhole = is_array($sent)
            && is_string($sent['base'] ?? null)
            && is_string($sent['commit'] ?? null)
            && is_int($sent['commits'] ?? null)
            && is_array($sent['files'] ?? null);

        return Option::when($isWhole, static fn (): self => new self(
            $sent['base'],
            $sent['commit'],
            $sent['commits'],
            array_values(array_filter($sent['files'], is_string(...))),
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
     * Whether the copy misses commits and both sides changed a file of it.
     */
    public function isBehindWithSharedFiles(): bool
    {
        return $this->isBehind() && $this->files !== [];
    }

    /**
     * Whether both sides changed a file that the lag before does not name.
     *
     * @param  Option<self>  $before
     * @return bool
     */
    public function hasNewFilesSince(Option $before): bool
    {
        $known = $before->map(static fn (self $lag): array => $lag->files)->getOrElse([]);

        return array_diff($this->files, $known) !== [];
    }

    /**
     * Whether the lag says the same as the other.
     */
    public function isSameLagAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}
