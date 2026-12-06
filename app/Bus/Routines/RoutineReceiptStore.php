<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineAdmissionClosed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Bus\Transaction;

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
        RoutineCommandReceipt::record($key, OutcomeTag::Returned, $encoded, null);
    }

    public function refuse(ReceiptKey $key, string $code): void
    {
        $this->assertTransaction();
        RoutineCommandReceipt::record($key, OutcomeTag::Thrown, null, $code);
    }

    /**
     * @param  list<string>  $types
     */
    public function replay(ReceiptKey $key, array $types): RoutineOutcome
    {
        $reader = RoutineRecord::reader(ReadRoutineCommandReceipt::class, 'identity', $key->identity);
        $receipt = $reader->read()->getOrElse(null);

        if ($receipt === null || $receipt->command_type !== $key->command->name
            || $receipt->command_version !== $key->command->version) {
            throw RoutineReceiptUncertain::forAction($key->identity);
        }

        if ($receipt->outcome_tag === OutcomeTag::Thrown && $receipt->failure_code !== null) {
            return RoutineOutcome::failed($receipt->failure_code);
        }

        if ($receipt->result === null) {
            throw RoutineReceiptUncertain::forAction($key->identity);
        }

        $result = $this->payload->replay($types, $key->command->version, $receipt->result);

        return RoutineOutcome::returned($result);
    }

    private function assertTransaction(): void
    {
        if (! $this->transaction->isOpen()) {
            throw RoutineAdmissionClosed::outsideTransaction();
        }
    }
}
