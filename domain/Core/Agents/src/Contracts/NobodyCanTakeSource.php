<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;

/**
 * A kind of goal that knows who qualifies for its work, and says when nobody does.
 */
interface NobodyCanTakeSource
{
    /**
     * Notes on the record that no agent qualifies for it; yes only the one time it is noted, and no for a record of
     * another kind, one that somebody can take or one that is noted already.
     */
    public function noteNobodyCanTake(RecordReference $record): bool;
}
