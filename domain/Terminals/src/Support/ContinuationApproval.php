<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\RefuseTerminalChatContinuation\RefuseTerminalChatContinuationCommand;
use Domain\Terminals\Commands\TerminalCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Gives the actions that let a waiting terminal go on with a chat, or refuse it, for its owner alone.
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
        return $this->answerTo($chat, __('terminals.continuation.allow'), AllowTerminalChatContinuationCommand::class);
    }

    /**
     * Deny with the code the terminal shows; none for anyone but the owner, and once no terminal waits.
     *
     * @param  TerminalChat  $chat
     * @return Option<PageActionData>
     */
    public function refusalFor(TerminalChat $chat): Option
    {
        return $this->answerTo($chat, __('terminals.continuation.deny'), RefuseTerminalChatContinuationCommand::class);
    }

    /**
     * The action that answers the terminal whose code the page shows.
     *
     * @param  TerminalChat  $chat
     * @param  string  $label
     * @param  class-string<TerminalCommand>  $command
     * @return Option<PageActionData>
     */
    private function answerTo(TerminalChat $chat, string $label, string $command): Option
    {
        return $chat->continue_code
            ->filter(fn (): bool => $chat->isWaitingForOwner() && $this->isOwner($chat))
            ->map(static fn (string $code): PageActionData => PageActionData::ofCommand(
                $label,
                $command,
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
