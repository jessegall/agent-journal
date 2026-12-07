<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Exceptions\RoutineAdmissionClosed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Bus\Transaction;
use PhpOption\Option;

final readonly class RoutineReceiptStore
{
    public function __construct(private Transaction $transaction, private RoutinePayload $payload) {}

    /**
     * @param  list<string>  $types
     */
    public function put(ReceiptKey $key, array $types, mixed $result): void
    {
        $this->assertTransaction();
        $encoded = $this->payload->freeze($types, $key->command->version, $result);
        RoutineCommandReceipt::record($key, OutcomeTag::Returned, $encoded);
    }

    public function refuse(ReceiptKey $key, string $code): void
    {
        $this->assertTransaction();
        RoutineCommandReceipt::record($key, OutcomeTag::Thrown, null, $code);
    }

    public function exists(ReceiptKey $key): bool
    {
        return $this->find($key)->isDefined();
    }

    /**
     * @param  list<string>  $types
     */
    public function replay(ReceiptKey $key, array $types): RoutineOutcome
    {
        $receipt = $this->read($key);

        if ($this->hasRecordedFailure($receipt)) {
            return RoutineOutcome::failed($receipt->failure_code);
        }

        if ($receipt->result === null) {
            throw RoutineReceiptUncertain::forAction($key->identity);
        }

        $result = $this->payload->replay($types, $key->command->version, $receipt->result);

        return RoutineOutcome::returned($result);
    }

    private function read(ReceiptKey $key): RoutineCommandReceipt
    {
        $receipt = $this->find($key)->getOrElse(null);

        if ($this->hasNoMatchingReceipt($receipt, $key)) {
            throw RoutineReceiptUncertain::forAction($key->identity);
        }

        return $receipt;
    }

    /**
     * @return Option<RoutineCommandReceipt>
     */
    private function find(ReceiptKey $key): Option
    {
        $reader = RoutineRecord::reader(ReadRoutineCommandReceipt::class, $key->identity);

        return $reader->read();
    }

    private function assertTransaction(): void
    {
        if (! $this->transaction->isOpen()) {
            throw RoutineAdmissionClosed::outsideTransaction();
        }
    }

    private function hasRecordedFailure(\App\Bus\Routines\Models\RoutineCommandReceipt $receipt): bool
    {
        return $receipt->outcome_tag === OutcomeTag::Thrown && $receipt->failure_code !== null;
    }

    /** @phpstan-assert-if-false !=null $receipt */
    private function hasNoMatchingReceipt(
        \App\Bus\Routines\Models\RoutineCommandReceipt|null $receipt,
        \App\Bus\Routines\ReceiptKey $key,
    ): bool
    {
        return $receipt === null || $receipt->command_type !== $key->command->name
            || $receipt->command_version !== $key->command->version;
    }
}
