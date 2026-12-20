<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Plans\Models\Plan;

/**
 * Takes a deleted plan out of every dock.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockPlan implements Job
{
    public function __construct(public string $planId) {}

    /**
     * Closes the plan's card wherever it is docked.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undock(RecordReference::to(Plan::class, $this->planId));
    }
}
