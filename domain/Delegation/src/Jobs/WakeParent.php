<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Contracts\NoticeTurns;
use Domain\Core\Agents\Dto\TextNotice;

/**
 * Signals the chosen parent once its request is saved on the stack.
 */
final readonly class WakeParent implements Job
{
    public function __construct(public string $actorId, public string $inboxId) {}

    /**
     * Gives the agent a notice for the specific chat that requested the dispatch.
     */
    public function handle(NoticeTurns $turns): void
    {
        $turns->start(TextNotice::of($this->actorId, $this->inboxId, self::wakePrompt()));
    }

    /**
     * The words that wake the agent for an automation.
     */
    private static function wakePrompt(): string
    {
        return __('delegation.prompts.automation_wake');
    }
}
