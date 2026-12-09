<?php

declare(strict_types=1);

namespace App\Records\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Bus\EventUnit;
use App\Records\Contracts\RecordRegistry;
use App\Records\Dtos\RecordPair;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Models\Link;
use App\Support\ActiveEventUnitRegistry;
use App\Support\Data\RecordIdentity;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\ConnectionInterface;

/**
 * Who may work with links between records: every granted actor, so the grants decide; a link starts from a record the
 * actor may change, or one the same action just made, and points to one they may read.
 */
final readonly class RecordLinkPolicy implements Policy
{
    public function __construct(
        private RecordRegistry $records,
        private ActiveEventUnitRegistry $units,
        private ConnectionInterface $database,
    ) {}

    public static function model(): string
    {
        return Link::class;
    }

    /**
     * @throws RecordUnavailable when the actor may not use one of the records
     */
    public function create(Actor $caller, RecordPair $records): Response
    {
        $source = $records->source;

        if ($this->isMadeInCurrentAction($source)) {
            $this->records->requireReadable($source);
        } else {
            $this->records->requireWritable($source);
        }

        $this->records->requireReadable($records->target);

        return Response::allow();
    }

    /**
     * @throws RecordUnavailable when the actor may not use one of the records
     */
    public function edit(Actor $caller, RecordPair $records): Response
    {
        $this->records->requireWritable($records->source);
        $this->records->requireReadable($records->target);

        return Response::allow();
    }

    private function isMadeInCurrentAction(RecordIdentity $record): bool
    {
        $unit = $this->units->activeFor($this->database);

        return $unit->map(static fn (EventUnit $active): bool => $active->inserted($record))->getOrElse(false);
    }
}
