<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\CreateAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftFieldValidator;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\ExampleDraftFactory;
use Domain\Automation\Support\SentenceReader;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\ServiceUseEditor;

#[Handles(CreateAutomationDraftCommand::class)]
final readonly class CreateAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftFieldValidator $fields,
        private ServiceUseEditor $services,
        private EditorAccess $access,
        private ExampleDraftFactory $examples,
        private SentenceReader $sentences,
    ) {}

    /**
     * The new draft of the actor.
     */
    public function handle(CreateAutomationDraftCommand $command, Actor $actor): AutomationDraft
    {
        $data = $command->data;
        $home = RecordReference::fromText($data->place);
        $known = $this->examples->fieldsOf($actor, $home, $data->example);
        $asked = $data->sentence->flatMap($this->sentences->fieldsOf(?, $home, $data->timezone()))->getOrElse([]);
        $chosen = $this->fields->checked($data->fields);
        $given = new DraftDefinition([...$known, ...$asked])->with($chosen)->fields;
        $fields = $this->services->checkedIn($actor, $home, new ServiceUseBag(), $given);

        $definition = new DraftDefinition()->with($fields);

        return AutomationDraft::create($actor, $data->place, $definition, $data->requestKey, $this->access);
    }
}
