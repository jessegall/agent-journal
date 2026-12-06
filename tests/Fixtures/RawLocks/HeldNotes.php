<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawLocks;

use Illuminate\Database\Eloquent\Builder;

/**
 * Locks notes with raw clauses, which the check finds, and takes a cache lock, which it leaves alone.
 */
final class HeldNotes
{
    public function hold(Builder $notes, object $cache): void
    {
        $notes->lockForUpdate();
        $notes->lock('for key share');
        $cache->lock('notes-publication');
    }
}
