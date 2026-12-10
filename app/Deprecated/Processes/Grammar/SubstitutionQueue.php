<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Processes\Grammar\Exceptions\NoSubstitutionFound;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;
use App\Deprecated\Processes\Grammar\PendingSegment;

/**
 * The segments of a word still to search for substitutions, in reading order, and the substitution found last, which
 * is read next as a line of its own.
 *
 * @deprecated
 */
final readonly class SubstitutionQueue
{
    /**
     * @param  list<PendingSegment>  $pending
     */
    private function __construct(public int $owner, public array $pending, public ShellSource|null $found = null) {}

    public static function of(UnparsedSubstitutionWord $toParse): self
    {
        return new self($toParse->owner, PendingSegment::allOf($toParse));
    }

    /**
     * @param  list<PendingSegment>  $pending  the segments after the one the substitution was found in
     */
    public function found(ShellSource $substitution, array $pending): self
    {
        return new self($this->owner, $pending, $substitution);
    }

    public function empty(): self
    {
        return new self($this->owner, []);
    }

    public function hasFound(): bool
    {
        return $this->found !== null;
    }

    public function foundSource(): ShellSource
    {
        return $this->found ?? throw NoSubstitutionFound::inQueue();
    }
}
