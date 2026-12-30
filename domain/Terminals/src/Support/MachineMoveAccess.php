<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Enums\MachineStatus;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Requires a private chat and an instruction from the user who owns the machines.
 */
final readonly class MachineMoveAccess
{
    public function __construct(
        private InboxesApi $inboxes,
        private UserActorType $users,
        private ActorUserReader $owners,
    ) {}

    /**
     * Refuses a move without permission from the machine's owner.
     */
    public function authorize(
        Actor $actor,
        TerminalChatResource $chat,
        MachineContract $source,
        MoveMachineAgentData $data,
    ): void {
        $filters = InboxFilters::all()->only($chat->inboxId)->withMembers();

        $private = $this->inboxes->findFirst($filters)->filter(
            fn (InboxContract $inbox): bool => $this->owners->allUnder($chat->ownerId, $inbox->memberActorIds()),
        );

        if ($private->isEmpty()) {
            throw MachineStartRefused::sharedChat();
        }

        if ($this->users->includes($actor) && $actor->actorId() === $chat->ownerId) {
            $this->assertSavedConfirmation($source, $data);

            return;
        }

        $message = $data->message->flatMap($this->inboxes->findMessageById(...))
            ->getOrThrow(MachineStartRefused::moveNeedsUser());

        if (! $this->agrees($message, $chat, $data)) {
            throw MachineStartRefused::moveNeedsUser();
        }

        $this->assertSavedConfirmation($source, $data);
    }

    /**
     * Whether the owner explicitly named this destination and accepted the saved copy if requested.
     */
    private function agrees(MessageContract $message, TerminalChatResource $chat, MoveMachineAgentData $data): bool
    {
        if ($message->actorId !== $chat->ownerId || $message->inboxId !== $chat->inboxId) {
            return false;
        }

        $words = ['machine' => $data->machine];
        $body = rtrim(trim($message->body), '.');

        if ($data->useSavedSnapshot) {
            return strcasecmp($body, __('terminals.machines.move_words.saved', $words)) === 0;
        }

        $lines = [
            __('terminals.machines.move_words.move', $words),
            __('terminals.machines.move_words.continue', $words),
            __('terminals.machines.move_words.back', $words),
        ];

        foreach ($lines as $line) {
            if (strcasecmp($body, $line) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Refuses an offline move unless the owner chose the last saved work.
     */
    private function assertSavedConfirmation(MachineContract $source, MoveMachineAgentData $data): void
    {
        if ($source->status->isNot(MachineStatus::Online) && ! $data->useSavedSnapshot) {
            throw MachineStartRefused::sourceOffline();
        }
    }
}
