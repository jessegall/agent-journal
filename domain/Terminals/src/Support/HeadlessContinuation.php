<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\ContinueTerminalChatHeadless\ContinueTerminalChatHeadlessCommand;
use Domain\Terminals\Data\AgentLoginData;
use Domain\Terminals\Models\TerminalChat;

/**
 * Says whether the owner of a closed terminal can have its agent go on without one, and gives the button or why not.
 */
final readonly class HeadlessContinuation
{
    public function __construct(
        private CurrentActor $current,
        private MachinePresence $machines,
        private AgentLoginReader $logins,
    ) {}

    /**
     * The button that has the agent go on; none for anyone but the owner, and while something keeps it from going on.
     *
     * @param  TerminalChat  $chat
     * @return Option<PageActionData>
     */
    public function actionFor(TerminalChat $chat): Option
    {
        if (! $this->isOffered($chat) || $this->blockerOf($chat)->isDefined()) {
            return new None();
        }

        return new Some(PageActionData::ofCommand(
            __('terminals.chat_notice.continue_headless'),
            ContinueTerminalChatHeadlessCommand::class,
            $chat->id,
        ));
    }

    /**
     * Why the button is not there, in a few words; none when it is, and for anyone it is not offered to.
     *
     * @param  TerminalChat  $chat
     * @return Option<string>
     */
    public function blockerFor(TerminalChat $chat): Option
    {
        if (! $this->isOffered($chat)) {
            return new None();
        }

        return $this->blockerOf($chat);
    }

    /**
     * What keeps the agent of the chat from going on without a terminal; none when nothing does.
     *
     * @param  TerminalChat  $chat
     * @return Option<string>
     */
    public function blockerOf(TerminalChat $chat): Option
    {
        if (! $chat->works_without_terminal) {
            return new Some(__('terminals.chat_notice.headless_off'));
        }

        $machine = $this->machineOf($chat);

        if ($machine->isEmpty()) {
            return new Some(__('terminals.chat_notice.headless_unknown_machine'));
        }

        if ($chat->has_own_flags) {
            return new Some(__('terminals.chat_notice.headless_own_flags'));
        }

        if ($this->isSignedOut($chat)) {
            return new Some(__('terminals.chat_notice.headless_signed_out'));
        }

        if (! $this->machines->isHere($machine->get())) {
            return new Some(__('terminals.chat_notice.headless_machine_offline'));
        }

        return new None();
    }

    /**
     * The machine the agent goes on on: that of its terminal, else the journal's own when it is not known.
     *
     * @param  TerminalChat  $chat
     * @return Option<string>
     */
    public function machineOf(TerminalChat $chat): Option
    {
        return $chat->machine_mark->isDefined()
            ? new Some($chat->machine_mark->get())
            : $this->machines->ownMachine();
    }

    /**
     * Whether the chat is one that who acts now could have go on.
     */
    private function isOffered(TerminalChat $chat): bool
    {
        return $chat->isContinuableByHand() && $this->current->actor()->actorId() === $chat->owner_id;
    }

    /**
     * Whether the account of the agent has no login the journal can give; the user's own login is not known here.
     */
    private function isSignedOut(TerminalChat $chat): bool
    {
        return $this->logins->loginOf($chat->driver_run_id)
            ->filter(static fn (AgentLoginData $login): bool => $login->token->isEmpty())
            ->isDefined();
    }
}
