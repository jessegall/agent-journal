<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunSubject;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what was added to what a run counts for, once for each run until it is forgotten.
 */
#[Scoped]
final class AddedRunSubjects
{
    /**
     * @var array<string, list<string>>
     */
    #[KeyedByName('run id')]
    private array $known = [];

    /**
     * What was added for the run, the first first.
     *
     * @param  string  $runId
     * @return list<string>
     */
    public function read(string $runId): array
    {
        $this->readMany([$runId]);

        return $this->known[$runId];
    }

    /**
     * Reads those of the runs that are not known yet, all at once.
     *
     * @param  list<string>  $runIds
     */
    public function readMany(array $runIds): void
    {
        $unknown = array_values(array_diff($runIds, array_keys($this->known)));

        if ($unknown === []) {
            return;
        }

        $this->known += array_fill_keys($unknown, []);

        // A run that lives for weeks can work for more chats than one query may give back.
        $rows = DriverRunSubject::queryUnder(DriverRun::query())->whereIn('driver_run_id', $unknown)->inPartsById();

        foreach ($rows as $row) {
            $this->known[$row->driver_run_id][] = $row->subject;
        }
    }

    /**
     * Has the next read of the run ask again, as its rows changed or may have been taken back.
     */
    public function forget(string $runId): void
    {
        unset($this->known[$runId]);
    }
}
