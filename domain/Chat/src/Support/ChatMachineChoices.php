<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ReloadSignalReader;
use Domain\Chat\Contracts\ChatMachineSource;
use Domain\Chat\Data\ChatMachineData;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Dto\OnMachine;

/**
 * Reads the machines offered for new chats and names the place of a chat on one.
 */
final readonly class ChatMachineChoices
{
    public function __construct(private Journal $journal, private ReloadSignalReader $reloadSignals) {}

    /**
     * The machines of this viewer, also those that take no chat now, with why.
     *
     * @return list<ChatMachineData>
     */
    public function offers(): array
    {
        return array_merge(...array_map(static fn (ChatMachineSource $source): array => $source->offers(), $this->sources()));
    }

    /**
     * The event groups that change the machines or whether they take a chat.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        return $this->reloadSignals->signalsOf(...array_map(get_class(...), $this->sources()));
    }

    /**
     * The account an agent of the user works on at one of their machines; refused while no part of the journal has
     * machines.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @param  Option<string>  $chosen  the account chosen for it, when there is one
     * @return string
     */
    public function accountFor(string $ownerId, AccountProvider $provider, Option $chosen = new None()): string
    {
        foreach ($this->sources() as $source) {
            return $source->accountFor($ownerId, $provider, $chosen);
        }

        throw ChatStartRefused::machinesUnavailable();
    }

    /**
     * The place of a chat about the project on the machine; refused while no part of the journal has machines, and for a
     * chat without a project.
     *
     * @param  string  $machine
     * @param  Option<string>  $project
     * @param  Option<string>  $sourceInbox  the chat it comes from
     * @return OnMachine
     */
    public function placeOn(
        string $machine,
        Option $project = new None(),
        Option $sourceInbox = new None(),
    ): OnMachine {
        $chosen = $project->getOrThrow(ChatStartRefused::machineNeedsProject());

        if ($this->sources() === []) {
            throw ChatStartRefused::machinesUnavailable();
        }

        return new OnMachine($machine, project: new Some($chosen), sourceInbox: $sourceInbox);
    }

    /**
     * @return list<ChatMachineSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ChatMachineSource::class)->make();
    }
}
