<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Models\ProcessSubject;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what was added to what a process counts for, once for each process until it is forgotten.
 */
#[Scoped]
final class AddedProcessSubjects
{
    /**
     * @var array<string, list<string>>
     */
    #[KeyedByName('process id')]
    private array $known = [];

    /**
     * What was added for the process, the first first.
     *
     * @param  string  $processId
     * @return list<string>
     */
    public function read(string $processId): array
    {
        $this->readMany([$processId]);

        return $this->known[$processId];
    }

    /**
     * Reads those of the processes that are not known yet, in batches.
     *
     * @param  list<string>  $processIds
     */
    public function readMany(array $processIds): void
    {
        $unknown = array_values(array_diff($processIds, array_keys($this->known)));

        if ($unknown === []) {
            return;
        }

        $this->known += array_fill_keys($unknown, []);

        $rows = ProcessSubject::queryUnder(Process::query())
            ->whereIn('process_id', $unknown)
            ->orderBy('process_id')
            ->orderBy('subject')
            ->inParts();

        foreach ($rows->collect()->sortBy('id') as $row) {
            $this->known[$row->process_id][] = $row->subject;
        }
    }

    /**
     * Has the next read of the process ask again, as its rows changed or may have been taken back.
     */
    public function forget(string $processId): void
    {
        unset($this->known[$processId]);
    }
}
