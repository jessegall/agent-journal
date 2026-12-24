<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\RecordWorkers;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Tells who works on a task, so they hear of a comment on it.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TaskWorkers implements RecordWorkers
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function workerIdsOf(RootModel $record): Option
    {
        if ($record instanceof Task) {
            return new Some($record->workerIds());
        }

        return None::create();
    }
}
