<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TurnOnAutomationDraft;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\TurnedOnDraftData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\DraftAssembler;
use Domain\Automation\Support\EditorAccess;

#[Handles(TurnOnAutomationDraftCommand::class)]
final readonly class TurnOnAutomationDraftHandler extends CommandHandler
{
    public function __construct(
        private DraftAssembler $assembler,
        private DraftAccess $draftAccess,
        private EditorAccess $editorAccess,
    ) {}

    /**
     * The automation the draft became.
     */
    public function handle(
        TurnOnAutomationDraftCommand $command,
        AutomationDraft $draft,
        Actor $actor,
    ): TurnedOnDraftData {
        $draft->assertVersion($command->version);

        $this->draftAccess->assertMayStart($actor, $draft);

        $drafted = $this->assembler->assemble($draft, $actor);
        $automation = $draft->trial()->getOrCall(static fn () => Automation::forDraft($drafted->maker));

        $automation->takeDraft($drafted, $this->editorAccess);

        $automation->leaveDraft();

        $draft->delete();

        return TurnedOnDraftData::from([
            'automationId' => $automation->id,
            'needsDecision' => $automation->awaitsDecision(),
        ]);
    }
}
