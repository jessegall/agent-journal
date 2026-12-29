<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\ApprovedTaskCheck;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Illuminate\Support\Collection;

/**
 * Stops the approved checks of waits that were taken away; none while nothing runs them.
 */
final readonly class EndApprovedChecks implements Job
{
    /**
     * @param  list<string>  $subjectIds
     */
    public function __construct(public array $subjectIds) {}

    /**
     * The end of the approved checks of these waits, leaving those of the kept ids; none without any.
     *
     * @param  Collection<int, TaskWait>  $waits
     * @param  list<string>  $keptIds
     * @return Option<self>
     */
    public static function of(Collection $waits, array $keptIds = []): Option
    {
        $ids = $waits->where('type', TaskWaitTypes::APPROVED_CHECK)
            ->pluck('subject_id')
            ->reject(static fn (string $id): bool => in_array($id, $keptIds, true))
            ->values()
            ->all();

        return Option::when($ids !== [], new self($ids));
    }

    /**
     * Stops the checks, so their commands run no more.
     */
    public function handle(Journal $journal): void
    {
        foreach ($journal->extensions()->implementing(ApprovedTaskCheck::class)->make() as $check) {
            $check->end($this->subjectIds);
        }
    }
}
