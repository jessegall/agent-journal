<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Terminals\Models\TerminalChat;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a terminal that waits to go on with its chat: its machine and the code it shows.
 */
#[TypeScript]
final class TerminalChatCardData extends RecordCardData
{
    /**
     * The card of the chat's terminal: that it waits for its owner, or that nothing waits any more.
     */
    public static function fromTerminalChat(TerminalChat $chat): self
    {
        $isWaiting = $chat->isWaitingForOwner();

        $badge = ReaderStateData::from([
            'label' => __($isWaiting ? 'terminals.continuation.waiting' : 'terminals.continuation.ended'),
            'tone' => $isWaiting ? StateTone::Warn : StateTone::Quiet,
        ]);

        $card = new self(
            __('terminals.continuation.notice_title'),
            self::titleOf($chat),
            Icon::Terminal,
            $badge,
            $isWaiting ? RecordCardStatus::Waiting : RecordCardStatus::Ended,
            route('projects.show', $chat->project_id),
        );

        if ($isWaiting) {
            return $card->withValue(RecordCardValueData::waitsForViewer());
        }

        return $card;
    }

    /**
     * The machine and the code of the terminal that requested to connect last, or what the card is about when there is
     * none.
     */
    private static function titleOf(TerminalChat $chat): string
    {
        $words = [];

        foreach ($chat->continue_machine as $machine) {
            $words[] = $machine;
        }

        foreach ($chat->continue_code as $code) {
            $words[] = __('terminals.continuation.code', ['code' => $code]);
        }

        if ($words === []) {
            return __('terminals.continuation.ended');
        }

        return implode(' · ', $words);
    }
}
