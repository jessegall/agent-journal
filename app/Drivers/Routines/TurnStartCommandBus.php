<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ReceiptKey;
use App\Bus\Routines\RoutineCommandScope;
use App\Bus\Routines\RoutineOutcome;
use App\Bus\Routines\RoutineReceiptStore;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\RoutineWriter;

final readonly class TurnStartCommandBus
{
    public function __construct(
        private JournalCommandDispatcher $bus,
        private RoutineWriter $writer,
        private RoutineCommandScope $scope,
        private RoutineReceiptStore $receipts,
    ) {}

    /**
     * @param  Command<bool>  $command
     */
    public function decide(Command $command, ActionIdentity $identity): bool
    {
        $key = $this->key($command, $identity);

        if ($this->hasReceipt($key)) {
            return $this->replay($key)->result === true;
        }

        return $this->send($key, $command);
    }

    /**
     * @param  Command<bool>  $command
     */
    public function claimSend(Command $command, ActionIdentity $identity): bool
    {
        $key = $this->key($command, $identity);

        return ! $this->hasReceipt($key) && $this->send($key, $command);
    }

    private function hasReceipt(ReceiptKey $key): bool
    {
        return $this->writer->write(fn () => $this->receipts->exists($key));
    }

    private function replay(ReceiptKey $key): RoutineOutcome
    {
        return $this->writer->write(fn () => $this->receipts->replay($key, RoutineCommandScope::DECISION));
    }

    /**
     * @param  Command<bool>  $command
     */
    private function send(ReceiptKey $key, Command $command): bool
    {
        $this->scope->within($key, function () use ($command): void {
            $this->bus->runAsJournal(CommandEntry::DriverWorker, 'routine turn handoff', $command);
        });

        return $this->replay($key)->result === true;
    }

    /**
     * @param  Command<bool>  $command
     */
    private function key(Command $command, ActionIdentity $identity): ReceiptKey
    {
        $type = new RoutineType($command::class, AgentContainerRoutine::VERSION);

        return new ReceiptKey($identity, $type);
    }
}
