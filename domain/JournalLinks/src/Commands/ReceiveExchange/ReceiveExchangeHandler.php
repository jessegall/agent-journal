<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ReceiveExchange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Dto\HeardJournal;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\JournalName;
use Domain\JournalLinks\Support\KnownKinds;
use Domain\JournalLinks\Support\LocalMembers;

#[Handles(ReceiveExchangeCommand::class)]
final readonly class ReceiveExchangeHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private JournalName $name,
        private LocalMembers $members,
    ) {}

    /**
     * Keeps who takes part there now. This journal understands no change yet, so each one that comes is counted as
     * received and skipped, and never holds up what follows.
     */
    public function handle(JournalLink $link, ExchangeData $data): ExchangeData
    {
        $received = max($link->received_number, $data->newestNumber());

        $link->hear(new HeardJournal($data->journal->safeName(), KnownKinds::of($data->knows), $received));

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        return new ExchangeData(
            new JournalNameData($this->name->value()),
            $this->members->of($link),
            ContractVersion::SPOKEN,
            ContractVersion::KNOWN_KINDS,
            $received,
        );
    }
}
