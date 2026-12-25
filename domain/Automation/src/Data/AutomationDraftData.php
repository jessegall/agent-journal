<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Automation\Enums\Limit;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A draft as its page shows it: what is known, what is left, and what the viewer may do with it.
 */
#[TypeScript]
final class AutomationDraftData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $version
     * @param  string  $title  the name someone gave it; empty for none
     * @param  string  $name  the name it has now, also when it comes from what it does
     * @param  string  $chat
     * @param  Option<DriverMarkData>  $chatMark  the mark of the agent in the chat
     * @param  Option<DriverMarkData>  $editorMark  the mark of the agent that changed it last
     * @param  Option<DraftAskData>  $ask  leaves it to the agent of the chat; none once one has it
     * @param  bool  $isWriting  whether an agent fills it in now
     * @param  string  $recipient  who a notice of it is for
     * @param  string  $place
     * @param  DraftTriggerData  $trigger
     * @param  string  $actionKey
     * @param  array<string, string>  $actionInput
     * @param  Limit  $limit
     * @param  list<AutomationIntegrationData>  $integrations
     * @param  list<string>  $left  the fields that are still to be filled in, such as trigger.phrase
     * @param  string  $leftLabel
     * @param  bool  $restricted  whether it names a chat or a folder the viewer may not see
     * @param  bool  $canChange
     * @param  string  $changeHref
     * @param  string  $moveHref
     * @param  PageActionData  $turnOn
     * @param  PageActionData  $run
     * @param  PageActionData  $delete
     * @param  Option<DraftRunData>  $lastRun
     * @param  list<AutomationApprovalData>  $approvals  what its user approves, as an agent made it
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly string $title,
        public readonly string $name,
        public readonly string $chat,
        public readonly Option $chatMark,
        public readonly Option $editorMark,
        public readonly Option $ask,
        public readonly bool $isWriting,
        public readonly string $recipient,
        public readonly string $place,
        public readonly DraftTriggerData $trigger,
        public readonly string $actionKey,
        #[LiteralTypeScriptType('Record<string, string>')]
        public readonly array $actionInput,
        public readonly Limit $limit,
        #[DataCollectionOf(AutomationIntegrationData::class)]
        public readonly array $integrations,
        public readonly array $left,
        public readonly string $leftLabel,
        public readonly bool $restricted,
        public readonly bool $canChange,
        public readonly string $changeHref,
        public readonly string $moveHref,
        public readonly PageActionData $turnOn,
        public readonly PageActionData $run,
        public readonly PageActionData $delete,
        public readonly Option $lastRun,
        #[DataCollectionOf(AutomationApprovalData::class)]
        public readonly array $approvals,
    ) {}

    /**
     * The draft as a chat shows it, where turning it on leaves the user in the chat.
     */
    public function inChat(): self
    {
        return clone ($this, ['turnOn' => $this->turnOn->staying()]);
    }
}
