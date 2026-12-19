<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\DialogDraftData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\DraftingOffData;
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
     * @param  string  $id
     * @return Option<DialogDraftData>
     */
    public function find(Actor $actor, string $id): Option;

    /**
     * The address a form sends the sentence to that it is drafted from.
     */
    public function address(): string;

    /**
     * Why no agent can draft now, with the link that turns drafting on again; none while agents can draft.
     *
     * @return Option<DraftingOffData>
     */
    public function offReason(): Option;

    /**
     * The card on a landing page that has an agent draft the dialog.
     */
    public function way(DialogReferenceData $dialog): WayData;
}
