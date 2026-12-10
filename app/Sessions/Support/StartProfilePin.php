<?php

declare(strict_types=1);

namespace App\Sessions\Support;

/**
 * The authorization profile a start was pinned to: its key and the revision in force at start.
 *
 * @deprecated
 */
final readonly class StartProfilePin
{
    public function __construct(public StartProfileKey $key, public int $revision) {}
}
