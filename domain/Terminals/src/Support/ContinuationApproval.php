<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Gives the action that lets a waiting terminal go on with a chat, for its owner alone.
 */
final readonly class ContinuationApproval
{
    public function __construct(private CurrentActor $current) {}

    /**
     * Allow with the code the terminal shows; none for anyone but the owner, and once no terminal waits.
     *
     * @param  TerminalChat  $chat
     * @return Option<PageActionData>
     */
    public function actionFor(TerminalChat $chat): Option
    {
        return $chat->continue_code
            ->filter(fn (): bool => $chat->isWaitingForOwner() && $this->isOwner($chat))
            ->map(static fn (string $code): PageActionData => PageActionData::ofCommand(
                __('terminals.continuation.allow'),
                AllowTerminalChatContinuationCommand::class,
                $chat->id,
                ['continueCode' => $code],
            ));
    }

    /**
     * Whether the terminal that waits is of who acts now.
     */
    private function isOwner(TerminalChat $chat): bool
    {
        return $this->current->actor()->actorId() === $chat->owner_id;
    }
}
