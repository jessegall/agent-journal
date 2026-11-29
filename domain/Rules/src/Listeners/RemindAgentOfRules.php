<?php

declare(strict_types=1);

namespace Domain\Rules\Listeners;

use App\Contracts\Events\Listener;
use App\Events\Hooks\ContextStarted;
use Domain\Rules\Support\ActiveRuleReader;

/**
 * Reminds an agent of every rule that is active now whenever its context starts again; rules are always given.
 */
final readonly class RemindAgentOfRules implements Listener
{
    public function __construct(private ActiveRuleReader $rules) {}

    public function handle(ContextStarted $event): void
    {
        foreach ($this->rules->reminders() as $reminder) {
            $event->reminders->add($reminder, true);
        }
    }
}
