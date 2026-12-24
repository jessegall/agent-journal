<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\AutomationOfferData;
use Domain\Automation\Data\ChatAutomationSpeakerData;
use Domain\Automation\Support\ActionRegistry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Offers to make an automation of what someone types in a chat, or of words chosen in a message.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AutomationOffer implements WordsOffer
{
    public function __construct(
        private ActionRegistry $actions,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offerIn(string $inboxId): Option
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $speakers = ChatAutomationSpeakerData::listOf($memberIds, $this->names->namesOf($memberIds));
        $chat = RecordReference::to(Inbox::class, $inboxId)->toText();
        $actionKeys = array_keys($this->actions->all());
        $createHref = ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class);

        return new Some(AutomationOfferData::in($chat, $createHref, $actionKeys, $speakers));
    }
}
