<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\DialogDraftData;
use PhpOption\Option;

/**
 * Reads the drafts an agent made of the creation dialogs.
 */
interface DialogDraftReader
{
    /**
     * The actor's newest draft; none before the first.
     *
     * @return Option<DialogDraftData>
     */
    public function newestOf(Actor $actor): Option;
}
