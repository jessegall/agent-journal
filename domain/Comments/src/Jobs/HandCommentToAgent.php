<?php

declare(strict_types=1);

namespace Domain\Comments\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Comments\Dto\CommentNotice;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Delivers the comments state's notice to its agent, also when the agent is idle.
 */
final readonly class HandCommentToAgent implements Job
{
    public function __construct(public CommentNotice $notice) {}

    /**
     * Gives it to the agent at its next step, and starts the agent when it does nothing.
     */
    public function handle(AgentsApi $agents): void
    {
        $agents->startWith($this->notice);
    }
}
