<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Data\RepeatData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An automation of a chat, as a row of the card that opens in place, with what its form starts from.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $status
     * @param  bool  $isOn
     * @param  bool  $needsSomeone  whether it waits for someone to change it
     * @param  Option<string>  $nextAt  the moment it runs next
     * @param  string  $localTime  the time as its zone's clock shows it
     * @param  string  $timezone
     * @param  RepeatData  $repeat  how its time comes back
     * @param  string  $actionKey
     * @param  string  $actionLabel
     * @param  Option<string>  $text  what it says; none when it needs no text
     * @param  int  $version
     * @param  list<ChatAutomationRunData>  $runs  the newest first
     * @param  string  $updateHref
     * @param  Option<PageActionData>  $switch  turns it on or off; none when it has to get another time first
     * @param  PageActionData  $delete
     */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $status,
        public readonly bool $isOn,
        public readonly bool $needsSomeone,
        public readonly Option $nextAt,
        public readonly string $localTime,
        public readonly string $timezone,
        public readonly RepeatData $repeat,
        public readonly string $actionKey,
        public readonly string $actionLabel,
        public readonly Option $text,
        public readonly int $version,
        #[DataCollectionOf(ChatAutomationRunData::class)]
        public readonly array $runs,
        public readonly string $updateHref,
        public readonly Option $switch,
        public readonly PageActionData $delete,
    ) {}
}
