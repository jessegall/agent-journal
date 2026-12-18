<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandedReads;

/**
 * Writes a mark once.
 */
final readonly class MarkCommand
{
    public function __construct(public MarkWrite $write, public string $parentId, public string $since) {}
}
