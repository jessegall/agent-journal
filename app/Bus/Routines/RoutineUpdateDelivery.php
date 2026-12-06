<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Exceptions\RoutineRegistrationInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Models\RoutineUpdate;
use Closure;
use PhpOption\Option;
use Spatie\LaravelData\Data;

final readonly class RoutineUpdateDelivery
{
    public function __construct(
        private RoutineWriter $writer,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineQueue $queue,
    ) {}

    public function accept(RoutineRun $run, string $messageKey, RoutineType $type, Data $input): RoutineUpdate
    {
        $this->assertInput($run, $type, $input);
        $stored = $this->payload->freezeInput($input, $type->version);
        $update = RoutineUpdate::accept($run->id, $messageKey, $type, $stored);

        if ($update->wasRecentlyCreated) {
            $this->queue->resume($run->id);

            return $update;
        }

        return $this->acceptedMessage($update);
    }

    private function assertInput(RoutineRun $run, RoutineType $type, Data $input): void
    {
        $definition = $this->registry->updateDefinition($run->routineType(), $type);

        if ($input::class !== $definition->input) {
            throw RoutinePayloadInvalid::forType($type->key());
        }
    }

    private function acceptedMessage(RoutineUpdate $update): RoutineUpdate
    {
        $message = $update->message();
        $existing = RoutineRecord::reader(ReadRoutineMessage::class, 'message', $message)->read();
        $failure = RoutineRegistrationInvalid::missing($message->key);

        return $existing->getOrThrow($failure);
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    public function deliverAt(RoutineRun $run, RoutineEntry $entry, Closure $drive): void
    {
        $this->replayDelivered($run, $entry, $drive);

        if ($entry->status !== EntryStatus::Pending || $entry->wasRecentlyCreated) {
            return;
        }

        $this->deliverAccepted($run, $entry, $drive);
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    private function replayDelivered(RoutineRun $run, RoutineEntry $entry, Closure $drive): void
    {
        $sequence = 0;

        do {
            $selection = new UpdateSelection($run->id, $entry->id, $sequence);
            $found = $this->select($selection);

            if ($found->isEmpty()) {
                break;
            }

            $update = $found->get();
            $drive($update);
            $sequence = $update->delivery_sequence ?? $sequence;
        } while (true);
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    private function deliverAccepted(RoutineRun $run, RoutineEntry $entry, Closure $drive): void
    {
        $selection = new UpdateSelection($run->id, null, 0);

        do {
            $update = $this->writer->write(
                fn () => $this->takeAccepted($run, $entry, $selection),
            );

            if ($update->isEmpty()) {
                return;
            }

            $drive($update->get());
        } while (true);
    }

    /**
     * @return Option<RoutineUpdate>
     */
    private function takeAccepted(RoutineRun $run, RoutineEntry $entry, UpdateSelection $selection): Option
    {
        $found = $this->select($selection);

        if ($found->isDefined()) {
            $sequence = $run->takeSequence();
            $found->get()->deliver($entry, $sequence);
        }

        return $found;
    }

    /**
     * @return Option<RoutineUpdate>
     */
    private function select(UpdateSelection $selection): Option
    {
        return RoutineRecord::reader(ReadRoutineUpdate::class, 'updates', $selection)->read();
    }
}
