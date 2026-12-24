<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftFields;

#[Handles(CreateAutomationDraftCommand::class)]
final readonly class CreateAutomationDraftHandler extends CommandHandler
{
    public function __construct(private DraftFields $fields, private AutomationAccess $access) {}

    /**
     * The new draft of the actor.
     */
    public function handle(CreateAutomationDraftCommand $command, Actor $actor): AutomationDraft
    {
        $data = $command->data;
        $definition = new DraftDefinition()->with($this->fields->checked($data->fields));

        return AutomationDraft::create($actor, $data->place, $definition, $data->requestKey, $this->access);
    }
}
