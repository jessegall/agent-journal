<?php

declare(strict_types=1);

namespace App\Records\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Records\Models\Link;

/**
 * Who may work with links between records: every granted actor, so the grants decide; a link starts from a record the
 * actor may change, or one the same action just made, and points to one they may read.
 */
final readonly class RecordLinkPolicy implements Policy
{
    public static function model(): string
    {
        return Link::class;
    }
}
