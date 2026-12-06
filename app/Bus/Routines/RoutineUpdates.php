<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Models\RoutineUpdate;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Illuminate\Database\DatabaseManager;
use PhpOption\Option;
use Spatie\LaravelData\Data;

final readonly class RoutineUpdates
{
    public function __construct(
        private DatabaseManager $databases,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
    ) {}

    public function accept(RoutineRun $run, string $messageKey, RoutineType $type, Data $input): void
    {
        $definition = $this->registry->updateDefinition($run->routineType(), $type);

        if ($input::class !== $definition->input) {
            throw RoutinePayloadInvalid::forType($type->key());
        }

        $stored = $this->payload->freezeInput($input, $type->version);
        RoutineUpdate::accept($run->id, $messageKey, $type, $stored);
    }

    /**
     * @param Closure(RoutineUpdate): void $drive
     */
    public function deliverAt(RoutineRun $run, RoutineEntry $entry, Closure $drive): void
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

        if ($entry->status !== EntryStatus::Pending || $entry->wasRecentlyCreated) {
            return;
        }

        $this->deliverAccepted($run, $entry, $drive);
    }

    /**
     * @param Closure(RoutineUpdate): void $drive
     */
    private function deliverAccepted(RoutineRun $run, RoutineEntry $entry, Closure $drive): void
    {
        $selection = new UpdateSelection($run->id, null, 0);

        do {
            $update = $this->databases->connection()->transaction(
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
        $context = ResolverContext::of(['updates' => $selection]);
        $reader = ResolverFactory::build(ReadRoutineUpdate::class, $context);

        return $reader->read();
    }
}
