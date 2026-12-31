<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\PageActionData;

/**
 * What an action on a page did, with the action that takes it back beside its notice.
 */
interface UndoableNotice extends ActionNotice
{
    /**
     * The action that takes it back.
     */
    public function undoAction(): PageActionData;
}
