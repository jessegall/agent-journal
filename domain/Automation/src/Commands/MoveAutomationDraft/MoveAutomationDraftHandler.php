<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\MoveAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\PlaceAccessRegistry;

#[Handles(MoveAutomationDraftCommand::class)]
final readonly class MoveAutomationDraftHandler extends CommandHandler
{
    public function __construct(private PlaceAccessRegistry $places) {}

    /**
     * The draft in its new chat; refused where the actor may not write.
     */
    public function handle(MoveAutomationDraftCommand $command, AutomationDraft $draft, Actor $actor): AutomationDraft
    {
        $home = RecordReference::fromText($command->data->place);

        if (! $this->places->mayWrite($actor, $home)) {
            throw AutomationRefused::unavailableReach();
        }

        $draft->moveTo($home);

        return $draft;
    }
}
