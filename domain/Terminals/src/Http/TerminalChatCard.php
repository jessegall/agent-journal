<?php

declare(strict_types=1);

namespace Domain\Terminals\Http;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\PageActionData;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Data\TerminalChatCardData;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The card of a terminal that waits to go on with its chat, with Allow for the chat's owner alone.
 */
#[ReloadSignal(TerminalChatEvent::class)]
#[CardOf(TerminalChat::class, TerminalChatCardData::class)]
final readonly class TerminalChatCard extends RecordCard
{
    public function __construct(private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return TerminalChat::query()->whereKey($recordId)->waitingToContinue()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (TerminalChat::query()->findMany($recordIds) as $chat) {
            $cards[$chat->id] = TerminalChatCardData::fromTerminalChat($chat)->withAction($this->allowOf($chat));
        }

        return $cards;
    }

    /**
     * Allow with the code the card shows; none for anyone but the owner, and once no terminal waits.
     *
     * @param  TerminalChat  $chat
     * @return Option<PageActionData>
     */
    private function allowOf(TerminalChat $chat): Option
    {
        return $chat->continue_code
            ->filter(
                fn (): bool => $chat->isWaitingForOwner() && $this->current->actor()->actorId() === $chat->owner_id,
            )
            ->map(static fn (string $code): PageActionData => PageActionData::ofCommand(
                __('terminals.continuation.allow'),
                AllowTerminalChatContinuationCommand::class,
                $chat->id,
                ['continueCode' => $code],
            ));
    }
}
