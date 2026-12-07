<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\EntryStatus;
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
        $update = $run->acceptRoutineUpdate($messageKey, $type, $stored);

        if ($this->wasCreated($update)) {
            $this->queue->resume($run->id);

            return $update;
        }

        return $this->acceptedMessage($update);
    }

    private function assertInput(RoutineRun $run, RoutineType $type, Data $input): void
    {
        $definition = $this->registry->updateDefinition($run->routine_type, $type);

        if ($input::class !== $definition->input) {
            throw RoutinePayloadInvalid::forType($type->key());
        }
    }

    private function acceptedMessage(RoutineUpdate $update): RoutineUpdate
    {
        $message = $update->message;
        $existing = RoutineRecord::reader(ReadRoutineMessage::class, $message)->read();
        $failure = RoutineRegistrationInvalid::missing($message->key);

        return $existing->getOrThrow($failure);
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    public function deliverAt(RoutineRun $run, RoutineEntry $entry, Closure $drive): bool
    {
        $hasReplayed = $this->replayDelivered($run, $entry, $drive);
        $isNewUntimedWait = $entry->wasRecentlyCreated && $entry->deadline_at === null;

        if ($this->hasObservedOrUntimedWait($entry, $isNewUntimedWait)) {
            return $hasReplayed;
        }

        return $this->deliverAccepted($run, $entry, $drive) || $hasReplayed;
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    private function replayDelivered(RoutineRun $run, RoutineEntry $entry, Closure $drive): bool
    {
        $sequence = 0;

        do {
            $selection = new UpdateSelection($run->id, $entry->id, $sequence, $entry->deadline_at);
            $found = $this->select($selection);

            if ($found->isEmpty()) {
                break;
            }

            $update = $found->get();
            $drive($update);
            $sequence = $update->delivery_sequence ?? $sequence;
        } while (true);

        return $sequence > 0;
    }

    /**
     * @param  Closure(RoutineUpdate): void  $drive
     */
    private function deliverAccepted(RoutineRun $run, RoutineEntry $entry, Closure $drive): bool
    {
        $selection = new UpdateSelection($run->id, null, 0, $entry->deadline_at);
        $hasDelivered = false;

        do {
            $update = $this->writer->write(
                fn () => $this->takeAccepted($run, $entry, $selection),
            );

            if ($update->isEmpty()) {
                return $hasDelivered;
            }

            $drive($update->get());
            $hasDelivered = true;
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
        return RoutineRecord::reader(ReadRoutineUpdate::class, $selection)->read();
    }

    private function wasCreated(\App\Bus\Routines\Models\RoutineUpdate $update): bool
    {
        return (bool) ($update->wasRecentlyCreated);
    }

    private function hasObservedOrUntimedWait(
        \App\Bus\Routines\Models\RoutineEntry $entry,
        bool $isNewUntimedWait,
    ): bool
    {
        return $entry->status !== EntryStatus::Pending || $isNewUntimedWait;
    }
}
