<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandTransaction;
use App\Bus\EventUnit;
use App\Records\Contracts\RecordLinker as RecordLinkerContract;
use App\Records\Contracts\RecordRepository;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\ActiveEventUnitRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class RecordLinker implements RecordLinkerContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private LinkResolver $link,

        // ----------[ Dependencies ]----------

        private RecordRepository $records,
        private CommandTransaction $transaction,
        private LinkRemoval $removal,
        private ActiveEventUnitRegistry $units,
        private ConnectionInterface $database,

    ) {}

    public function link(RecordIdentity $source, RecordIdentity $target): void
    {
        $from = $this->sourceForLink($source);
        [$from, $to] = $this->lockedPair($from, $target);
        $existing = $this->link->between($from, $to)->optional()->resolve();

        if ($existing->isEmpty()) {
            Link::createForModels($from, $to);
        }
    }

    public function unlink(RecordIdentity $source, RecordIdentity $target): void
    {
        $this->removal->removeBetween(...$this->lockedPair($this->records->requireWritable($source), $target));
    }

    private function sourceForLink(RecordIdentity $record): Model&LockingModel
    {
        $inserted = $this->units->activeFor($this->database)
            ->map(fn (EventUnit $unit): bool => $unit->inserted($record))
            ->getOrElse(false);

        if ($inserted) {
            return $this->records->requireReadable($record);
        }

        return $this->records->requireWritable($record);
    }

    /**
     * The source and the target the actor may read, locked in alias and id order so two writers never wait on each
     * other the other way round.
     *
     * @return array{Model&LockingModel, Model&LockingModel}
     */
    private function lockedPair(Model&LockingModel $from, RecordIdentity $target): array
    {
        $to = $this->records->requireReadable($target);
        $this->transaction->assertRunning($from->getConnection());

        $ordered = [
            $from,
            $to,
        ];

        usort(
            $ordered,
            fn (Model&LockingModel $one, Model&LockingModel $other) => [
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

    private static function lock(Model&LockingModel $record): void
    {
        $record::locked()->whereKey($record->getKey())->first();
    }
}
