<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\JournalModel;
use App\Records\Dtos\RecordPair;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the two records of a link, each locked, in type and id order so two writers never wait on each other the
 * other way round. The class using it takes a LinkTypeRegistry named linkTypes.
 */
trait LocksRecordPairs
{
    /**
     * The source and the target, both locked.
     *
     * @return array{Model&LockingModel, Model&LockingModel}
     */
    private function lockedPair(RecordPair $records): array
    {
        $source = $records->source;
        $target = $records->target;

        $order = [
            $source->type,
            $source->id,
        ] <=> [
            $target->type,
            $target->id,
        ];

        $locksSourceFirst = $order <= 0;

        if ($locksSourceFirst) {
            $from = $this->lockedRecord($source);

            return [
                $from,
                $this->lockedRecord($target),
            ];
        }

        $to = $this->lockedRecord($target);

        return [
            $this->lockedRecord($source),
            $to,
        ];
    }

    private function lockedRecord(RecordIdentity $record): JournalModel
    {
        $class = $this->linkTypes->modelFor($record->type);

        return $class::locked()->whereKey($record->id)->firstOrFail();
    }
}
