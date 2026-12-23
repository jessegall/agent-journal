<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\WayData;

/**
 * Reads the drafts an agent made of the creation dialogs.
 */
interface DialogDraftReader
{
    /**
     * The actor's draft with the id; none when the actor has no such draft.
     *
     * @param  Actor  $actor
     * @param  string  $draftId
     * @return Option<DialogDraftData>
     */
    public function find(Actor $actor, string $draftId): Option;

    /**
     * The address a form sends the sentence to that it is drafted from.
     */
    public function address(): string;

    /**
     * Whether an agent can draft now.
     */
    public function canDraft(): bool;

    /**
     * The card on a landing page that has an agent draft the dialog.
     */
    public function way(DialogReferenceData $dialog): WayData;
}
