<?php

declare(strict_types=1);

namespace Domain\Terminals\Http;

use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Terminals\Data\TerminalChatCardData;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\ContinuationApproval;
use Override;

/**
 * The card of a terminal that waits to go on with its chat, with Allow for the chat's owner alone.
 */
#[ReloadSignal(TerminalChatEvent::class)]
#[CardOf(TerminalChat::class, TerminalChatCardData::class)]
final readonly class TerminalChatCard extends RecordCard
{
    public function __construct(private ContinuationApproval $approval) {}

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
            $cards[$chat->id] = TerminalChatCardData::fromTerminalChat($chat)->withAction($this->approval->actionFor($chat));
        }

        return $cards;
    }
}
