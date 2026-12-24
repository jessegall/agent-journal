<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Gives a draft an agent fills in its card in the chat, once it waits for the user.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class OfferDraftInChat
{
    public function __construct(
        private ChatApi $chats,
        private DraftGapFinder $gaps,
        private AutomationAccess $access,
    ) {}

    /**
     * Docks the card once; it changes with the draft from then on, and stays closed for who closed it.
     */
    public function handle(AutomationDraftEvent $event): void
    {
        $place = RecordReference::fromText($event->place);

        $draft = AutomationDraft::findById($event->draftId)
            ->filter($this->access->isDraftOfAgent(...))
            ->filter($this->gaps->waitsForUser(...));

        if ($place->isOf(Inbox::class) && $draft->isDefined()) {
            $this->chats->dock($place->id, RecordReference::to(AutomationDraft::class, $event->draftId));
        }
    }
}
