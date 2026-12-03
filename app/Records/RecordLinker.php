<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandTransaction;
use App\Records\Contracts\RecordLinker as RecordLinkerContract;
use App\Records\Contracts\RecordRepository;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordLinker implements RecordLinkerContract
{
    public function __construct(
        private RecordRepository $records,
        private CommandTransaction $transaction,
        private LinkRemoval $removal,
    ) {}

    public function linkPublished(RecordIdentity $source, RecordIdentity $target): void
    {
        $from = $this->records->requireReadable($source);
        $this->transaction->assertRunning($from->getConnection());
        Link::createForModels($from, $this->records->requireReadable($target));
    }

    public function link(RecordIdentity $source, RecordIdentity $target): void
    {
        [$from, $to] = $this->lockedPair($source, $target);
        Link::createForModels($from, $to);
    }

    public function unlink(RecordIdentity $source, RecordIdentity $target): void
    {
        [$from, $to] = $this->lockedPair($source, $target);
        $this->removal->removeBetween($from, $to);
    }

    /**
     * The source the actor may change and the target they may read, locked in alias and id order so two writers
     * never wait on each other the other way round.
     *
     * @return array{Model, Model}
     */
    private function lockedPair(RecordIdentity $source, RecordIdentity $target): array
    {
        $from = $this->records->requireWritable($source);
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
