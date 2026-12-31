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
use Domain\Terminals\Data\TerminalMachineData;
use Domain\Terminals\Dto\ClosedTerminal;
use Domain\Terminals\Exceptions\TerminalChatRefused;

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
     * @param  ClosedTerminal  $chat
     * @return Option<PageActionData>
     */
    public function actionFor(ClosedTerminal $chat): Option
    {
        if (! $this->isOffered($chat) || $this->blockerOf($chat)->isDefined()) {
            return new None();
        }

        return new Some(PageActionData::ofCommand(
            __('terminals.chat_notice.continue_headless'),
            ContinueTerminalChatHeadlessCommand::class,
            $chat->chatId,
        ));
    }

    /**
     * Why the button is not there, in a few words; none when it is, and for anyone it is not offered to.
     *
     * @param  ClosedTerminal  $chat
     * @return Option<string>
     */
    public function blockerFor(ClosedTerminal $chat): Option
    {
        if (! $this->isOffered($chat)) {
            return new None();
        }

        return $this->blockerOf($chat);
    }

    /**
     * What keeps the agent of the chat from going on without a terminal; none when nothing does.
     *
     * @param  ClosedTerminal  $chat
     * @return Option<string>
     */
    public function blockerOf(ClosedTerminal $chat): Option
    {
        $machine = $this->machineOf($chat);

        if ($machine->isEmpty()) {
            return new Some(__('terminals.chat_notice.headless_unknown_machine'));
        }

        if ($chat->hasOwnFlags) {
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
     * The machine the agent goes on on; refused with what keeps it from going on.
     *
     * @param  ClosedTerminal  $chat
     * @return TerminalMachineData
     */
    public function machineToGoOnOn(ClosedTerminal $chat): TerminalMachineData
    {
        foreach ($this->blockerOf($chat) as $reason) {
            throw TerminalChatRefused::cannotGoOn($reason);
        }

        return new TerminalMachineData($this->machineOf($chat)->get());
    }

    /**
     * The machine of its terminal while that one is here, else the journal's own when there is one.
     *
     * @param  ClosedTerminal  $chat
     * @return Option<string>
     */
    private function machineOf(ClosedTerminal $chat): Option
    {
        return $chat->machineMark
            ->filter($this->machines->isHere(...))
            ->orElse($this->machines->ownMachine())
            ->orElse($chat->machineMark);
    }

    /**
     * Whether the chat is one that who acts now could have go on.
     */
    private function isOffered(ClosedTerminal $chat): bool
    {
        return $chat->isContinuableByHand && $this->current->actor()->actorId() === $chat->ownerId;
    }

    /**
     * Whether the account of the agent has no login the journal can give; the user's own login is not known here.
     */
    private function isSignedOut(ClosedTerminal $chat): bool
    {
        return $this->logins->loginOf($chat->driverRunId)
            ->filter(static fn (AgentLoginData $login): bool => $login->token->isEmpty())
            ->isDefined();
    }
}
