<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverUse;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * Reads every inbox of the ids once, as the subject of its loop, so no query runs on a pass.
 */
final readonly class LoopSubjectReadHandler
{
    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function labels(array $ids): array
    {
        $labels = [];

        foreach (InboxResolver::collection($ids)->resolve() as $inbox) {
            $labels[] = $inbox->label;
        }

        return $labels;
    }
}
