<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\AskForAutomation;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Automation\Commands\AutomationCommand;
use Domain\Automation\Data\AskForAutomationData;
use Domain\Automation\Resources\AutomationDraftResource;

/**
 * Gives the agent of a chat the wish for an automation: a new draft there, and the words of the user in the chat.
 *
 * @extends AutomationCommand<AutomationDraftResource>
 */
#[Atomic]
final readonly class AskForAutomationCommand extends AutomationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public AskForAutomationData $data) {}
}
