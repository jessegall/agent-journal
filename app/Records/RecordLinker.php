<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandTransaction;
use App\Bus\EventUnit;
use App\Records\Contracts\RecordLinker as RecordLinkerContract;
use App\Records\Contracts\RecordRepository;
use App\Records\Models\Link;
use App\Support\ActiveEventUnits;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordLinker implements RecordLinkerContract
{
    public function __construct(
        private RecordRepository $records,
        private CommandTransaction $transaction,
        private LinkRemoval $removal,
        private ActiveEventUnits $units,
        private ConnectionInterface $database,
    ) {}

    public function link(RecordIdentity $source, RecordIdentity $target): void
    {
        $from = $this->isMadeByThisAction($source)
            ? $this->records->requireReadable($source)
            : $this->records->requireWritable($source);
        Link::createForModels(...$this->lockedPair($from, $target));
    }

    public function unlink(RecordIdentity $source, RecordIdentity $target): void
    {
        $this->removal->removeBetween(...$this->lockedPair($this->records->requireWritable($source), $target));
    }

    /**
     * Whether the action running now inserted the record, which it may link from whatever the actor may later change,
     * as a published report it may never change.
     */
    private function isMadeByThisAction(RecordIdentity $record): bool
    {
        return $this->units->activeFor($this->database)
            ->map(fn (EventUnit $unit): bool => $unit->inserted($record))
            ->getOrElse(false);
    }

    /**
     * The source and the target the actor may read, locked in alias and id order so two writers never wait on each
     * other the other way round.
     *
     * @return array{Model, Model}
     */
    private function lockedPair(Model $from, RecordIdentity $target): array
    {
        $to = $this->records->requireReadable($target);
        $this->transaction->assertRunning($from->getConnection());

        $ordered = [
            $from,
            $to,
        ];

        usort(
            $ordered,
            fn (Model $one, Model $other) => [
                $one->getMorphClass(),
                (string) $one->getKey(),
            ] <=> [
                $other->getMorphClass(),
                (string) $other->getKey(),
            ],
        );

        self::lock($ordered[0]);
        self::lock($ordered[1]);

        return [
            $from,
            $to,
        ];
    }

    private static function lock(Model $record): void
    {
        $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->first();
    }
}
