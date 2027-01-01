<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Models\SharedLinkLease;

/**
 * Closes what is shared of the record types of domains that go away.
 */
final readonly class SharedTypeCloser
{
    public function __construct(private Journal $journal) {}

    /**
     * Ends the links and drops the reviews of every record type of the domains, and closes the lease until it is renewed
     * without them. Turning a domain back on gives none of them back.
     *
     * @param  list<Domain>  $domains
     */
    public function close(array $domains): void
    {
        $owners = array_map(get_class(...), $domains);
        $types = [];

        foreach ($this->journal->models()->implementing(Shareable::class)->all() as $model) {
            if (in_array($model->owner, $owners, true)) {
                $types[] = $model->recordType->get();
            }
        }

        if ($types === []) {
            return;
        }

        SharedLink::endAll(SharedLink::query()->forTypes($types), SharedLinkEndReason::SwitchedOff);

        SharedCopy::dropReviewsOf(SharedCopy::query()->whereIn('record_type', $types));

        SharedLinkLease::pause();
    }
}
