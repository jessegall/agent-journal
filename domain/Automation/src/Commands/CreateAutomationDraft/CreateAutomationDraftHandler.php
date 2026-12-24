<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftFields;
use Domain\Automation\Support\ServiceChoices;
use Domain\Automation\Support\ServiceUses;

#[Handles(CreateAutomationDraftCommand::class)]
final readonly class CreateAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftFields $fields,
        private ServiceChoices $services,
        private AutomationAccess $access,
    ) {}

    /**
     * The new draft of the actor.
     */
    public function handle(CreateAutomationDraftCommand $command, Actor $actor): AutomationDraft
    {
        $data = $command->data;
        $fields = $this->fields->checked($data->fields);

        if (isset($fields['integrations'])) {
            $fields['integrations'] = $this->services->checked(
                $actor,
                RecordReference::fromText($data->place),
                new ServiceUses(),
                $fields['integrations'],
            );
        }

        $definition = new DraftDefinition()->with($fields);

        return AutomationDraft::create($actor, $data->place, $definition, $data->requestKey, $this->access);
    }
}
