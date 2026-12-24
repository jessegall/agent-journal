<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\AskForAutomation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use Domain\Automation\Data\AskForAutomationData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftHandover;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(AskForAutomationCommand::class)]
final readonly class AskForAutomationHandler extends CommandHandler
{
    public function __construct(
        private AutomationAccess $access,
        private DraftHandover $handover,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The new draft. The agent is told of it before it gets the words, so both reach it in the same turn.
     */
    public function handle(Actor $actor, AskForAutomationData $data): AutomationDraft
    {
        $draft = AutomationDraft::create($actor, $data->place, new DraftDefinition(), new None(), $this->access);

        $this->handover->give($draft, 'automation.prompts.asked', $data->timezone);
        $this->inboxes->send($draft->homeReference()->id, $data->body, files: $data->files);

        return $draft;
    }
}
