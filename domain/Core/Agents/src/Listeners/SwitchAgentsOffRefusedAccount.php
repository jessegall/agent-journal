<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Drivers\Accounts\Events\AccountSignInRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Turns\UsedUpAccountSwitcher;

/**
 * Moves the agents whose program runs on a refused account to another that works.
 */
final readonly class SwitchAgentsOffRefusedAccount
{
    public function __construct(private UsedUpAccountSwitcher $switcher) {}

    /**
     * Switches each of them; one a user put there by hand stays, as does one a switch is refused for.
     */
    public function handle(AccountSignInRefused $event): void
    {
        foreach (Agent::query()->onAccount($event->accountId)->whereHas('openRuns')->pluck('id') as $agentId) {
            rescue(fn () => $this->switcher->switchWhenUsedUp($agentId));
        }
    }
}
