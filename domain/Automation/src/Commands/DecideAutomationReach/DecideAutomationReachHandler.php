<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DecideAutomationReach;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\AutomationAccess;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Applies a human decision while the automation is locked.
 */
#[Handles(DecideAutomationReachCommand::class)]
final readonly class DecideAutomationReachHandler extends CommandHandler
{
    public function __construct(private AutomationAccess $access) {}

    /**
     * Records approval or decline for the displayed revision.
     */
    public function handle(DecideAutomationReachCommand $command, Automation $automation, Actor $actor): Automation
    {
        if (! $this->access->mayDecide($actor, $automation, $command->approved)) {
            throw new AuthorizationException();
        }

        $automation->decideReach($actor, $command->version, $command->approved);

        return $automation;
    }
}
