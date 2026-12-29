<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\AutomationOfferData;
use Domain\Automation\Data\ChatAutomationSpeakerData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Offers to make an automation of what someone types in a chat, or of words chosen in a message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AutomationOffer implements WordsOffer
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerIn(InboxContract $chat): Option
    {
        $memberIds = $chat->memberActorIds();
        $speakers = ChatAutomationSpeakerData::listOf($memberIds, $this->names->namesOf($memberIds));
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();
        $createHref = ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class);

        return new Some(AutomationOfferData::in($place, $createHref, $speakers));
    }
}
