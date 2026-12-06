<?php

declare(strict_types=1);

namespace Tests\Fixtures\InlineArguments;

use Generator;

/**
 * Returned and yielded calls that take an object built with new: kept inline, wrapped one argument per line once the
 * new takes more than two, and still refused when a call with arguments sits inside a wrapped new.
 */
final readonly class StartedStates
{
    public function __construct(private CopyService $states) {}

    public function wrapped(string $source, string $target, int $size): Generator
    {
        yield $this->states->copy(new CopyRefused(
            $source,
            $target,
            $size,
        ));
    }

    public function short(string $source): string
    {
        return $this->states->copy(new CopyRefused($source));
    }

    public function unwrapped(string $source, string $target, int $size): Generator
    {
        yield $this->states->copy(new CopyRefused($source, $target, $size));
    }

    public function halfWrapped(string $source, string $target, int $size): string
    {
        return $this->states->copy(new CopyRefused($source, $target,
            $size,
        ));
    }

    public function callInside(string $source, string $target): string
    {
        return $this->states->copy(new CopyRefused(
            $source,
            $target,
            $this->states->sizeOf($source),
        ));
    }
}
