<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Support;

use App\Deprecated\Sessions\Support\StartProfileKey;
/**
 * The authorization profile a start was pinned to: its key and the revision in force at start.
 *
 * @deprecated
 */
final readonly class StartProfilePin
{
    public function __construct(public StartProfileKey $key, public int $revision) {}
}
