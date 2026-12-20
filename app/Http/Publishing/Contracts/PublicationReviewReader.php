<?php

declare(strict_types=1);

namespace App\Http\Publishing\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PublicationReviewData;

/**
 * Compares the files each agent that started before would get now with the version it has in use, file by file.
 */
interface PublicationReviewReader
{
    /**
     * The agents whose files would change, with the action that publishes to them.
     *
     * @param  Option<list<string>>  $among  the only agents to review; every agent without them
     * @return PublicationReviewData
     */
    public function review(Option $among = new None()): PublicationReviewData;

    /**
     * The action that opens the review, named after how many of the user's agents it reaches; none while nothing waits.
     *
     * @param  DialogReferenceData  $dialog
     * @param  Option<list<string>>  $among
     * @return Option<PageActionData>
     */
    public function pendingAction(DialogReferenceData $dialog, Option $among = new None()): Option;
}
