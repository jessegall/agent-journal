<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandedReads;

/**
 * What a writer writes as a mark.
 */
final readonly class MarkWrite
{
    public function __construct(public string $occurrence) {}
}
