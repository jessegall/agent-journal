<?php

declare(strict_types=1);

namespace Domain\Comments\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Records\RecordReference;
use Domain\Comments;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The comments as other domains use them.
 */
#[Scoped]
#[Bind(Comments\CommentsApi::class)]
interface CommentsApi extends DomainApi
{
    /**
     * Tells the agents that work on each record of the newest comment of each open talk on it, unless they know it.
     */
    public function tellAgentsOf(RecordReference ...$records): void;
}
