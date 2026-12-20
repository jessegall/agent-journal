<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Projects\Models\ProjectCheckout;

/**
 * Offers a new checkout's folder to the dock of one chat: the chat it was made for, or the chat its agent works in now.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewCheckout implements Job
{
    /**
     * @param  string  $checkoutId
     * @param  Option<string>  $inboxId  the chat the checkout was made for; none for the chat its agent works in now
     */
    public function __construct(public string $checkoutId, public Option $inboxId = new None()) {}

    /**
     * Offers the folder in that chat; nothing for an agent that works in no chat.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        $record = RecordReference::to(ProjectCheckout::class, $this->checkoutId);

        foreach ($this->inboxId->orElse($currentInbox->id()) as $inboxId) {
            $chat->dock($inboxId, $record);
        }
    }
}
