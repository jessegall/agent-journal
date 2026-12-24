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
use Domain\Automation\Support\DraftFieldValidator;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\ServiceUseEditor;

#[Handles(CreateAutomationDraftCommand::class)]
final readonly class CreateAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftFieldValidator $fields,
        private ServiceUseEditor $services,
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
                new ServiceUseBag(),
                $fields['integrations'],
            );
        }

        $definition = new DraftDefinition()->with($fields);

        return AutomationDraft::create($actor, $data->place, $definition, $data->requestKey, $this->access);
    }
}
