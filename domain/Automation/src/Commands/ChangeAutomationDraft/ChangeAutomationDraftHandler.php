<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\ChangeAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftFieldValidator;
use Domain\Automation\Support\ServiceUseEditor;

#[Handles(ChangeAutomationDraftCommand::class)]
final readonly class ChangeAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftFieldValidator $fields,
        private ServiceUseEditor $services,
        private AutomationAccess $access,
    ) {}

    /**
     * The draft with the change in it.
     */
    public function handle(ChangeAutomationDraftCommand $command, AutomationDraft $draft, Actor $actor): AutomationDraft
    {
        $change = $this->fields->checked($command->data->fields);

        if (isset($change['integrations'])) {
            $change['integrations'] = $this->services->checked(
                $actor,
                $draft->homeReference(),
                $draft->definition()->services(),
                $change['integrations'],
            );
        }

        $draft->change($actor, $change, $this->access);

        return $draft;
    }
}
