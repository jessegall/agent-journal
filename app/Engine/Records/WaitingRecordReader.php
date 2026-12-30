<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\Contracts\WaitingRecordSource;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingSelection;
use App\Engine\Records\Dto\WaitingViewer;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads the waiting records of every running domain through the sources they name: a query for each model, however many
 * records there are.
 */
#[Scoped]
final readonly class WaitingRecordReader implements Contracts\WaitingRecordReader
{
    public function __construct(
        private Journal $journal,
        private ReloadSignalReader $signals,
        private UserActorType $userType,
        private ActorUserReader $users,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findMany(WaitingRecordFilters $filters): array
    {
        if ($filters->fitsNothing() || ! $this->userType->includes($filters->viewer)) {
            return [];
        }

        $viewer = new WaitingViewer($filters->viewer, $this->users->idsBeside($filters->viewer));
        $selection = new WaitingSelection($viewer, $filters->most, $filters->askerActorIds);
        $found = [];

        foreach ($this->sources()->all() as $source) {
            if ($filters->includes($source->attribute(ForRecord::class)->model)) {
                array_push($found, ...$source->make()->waitingFor($selection));
            }
        }

        usort($found, static fn (WaitingRecord $one, WaitingRecord $other): int => $one->since <=> $other->since);

        return array_slice($found, 0, $filters->most);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingAmong(array $records): array
    {
        $waiting = [];

        foreach ($this->sources()->all() as $source) {
            $model = $source->attribute(ForRecord::class)->model;
            $ofModel = array_filter($records, static fn (RecordReference $record): bool => $record->isOf($model));

            if ($ofModel !== []) {
                $ids = $source->make()->waitingAmong(array_column($ofModel, 'id'));

                array_push($waiting, ...array_map(RecordReference::to($model, ?), $ids));
            }
        }

        return $waiting;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(RecordReference $record): bool
    {
        return $this->waitingAmong([$record]) !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return $this->signals->signalsOf(...$this->sources()->names());
    }

    /**
     * The sources of the domains that run.
     *
     * @return ClassSelection<WaitingRecordSource>
     */
    private function sources(): ClassSelection
    {
        return $this->journal->extensions()->implementing(WaitingRecordSource::class);
    }
}
