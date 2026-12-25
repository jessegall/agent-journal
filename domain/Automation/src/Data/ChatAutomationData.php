<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Automation\Enums\Limit;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An automation of a chat, as a row of the card that opens in place, with what its form starts from.
 */
#[TypeScript]
final class ChatAutomationData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $title
     * @param  string  $status
     * @param  bool  $isOn
     * @param  bool  $needsSomeone  whether it waits for someone to change it
     * @param  Option<string>  $nextAt  the moment it runs next; none when it waits for words
     * @param  ChatAutomationTriggerData  $trigger  what it waits for
     * @param  string  $when  what it waits for, as one line
     * @param  string  $actionKey
     * @param  string  $actionLabel
     * @param  Option<string>  $text  what it says; none when it needs no text
     * @param  int  $version
     * @param  Limit  $limit
     * @param  int  $historyVersion
     * @param  string  $updateHref
     * @param  string  $href  its own page, where each value changes
     * @param  Option<PageActionData>  $switch  turns it on or off; none when it has to get another time first
     * @param  PageActionData  $delete
     * @param  array<string, string>  $actionInput
     * @param  array<string, string>  $actionDetails
     * @param  bool  $restricted
     * @param  bool  $hasReview
     * @param  Option<ChatAutomationPlaceData>  $source
     * @param  Option<ChatAutomationPlaceData>  $destination
     * @param  Option<PageActionData>  $approve
     * @param  Option<PageActionData>  $decline
     * @param  Option<string>  $recipient
     * @param  Option<string>  $madeBy  who made it; none for the viewer's own
     * @param  Option<CheckDisplayData>  $check
     * @param  list<AutomationIntegrationData>  $integrations
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly string $status,
        public readonly bool $isOn,
        public readonly bool $needsSomeone,
        public readonly Option $nextAt,
        public readonly ChatAutomationTriggerData $trigger,
        public readonly string $when,
        public readonly string $actionKey,
        public readonly string $actionLabel,
        public readonly Option $text,
        public readonly int $version,
        public readonly Limit $limit,
        public readonly int $historyVersion,
        public readonly string $updateHref,
        public readonly string $href,
        public readonly Option $switch,
        public readonly PageActionData $delete,
        public readonly bool $restricted,
        public readonly bool $hasReview,
        public readonly Option $source,
        public readonly Option $destination,
        public readonly Option $approve,
        public readonly Option $decline,
        public readonly Option $recipient,
        public readonly Option $madeBy,
        #[LiteralTypeScriptType('Record<string, string>')]
        public readonly array $actionInput = [],
        #[LiteralTypeScriptType('Record<string, string>')]
        public readonly array $actionDetails = [],
        public readonly Option $check = new None(),
        #[DataCollectionOf(AutomationIntegrationData::class)]
        public readonly array $integrations = [],
    ) {}
}
