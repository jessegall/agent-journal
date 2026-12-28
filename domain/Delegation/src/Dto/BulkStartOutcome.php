<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;

/**
 * Which of several jobs a child agent does now, and for which none was started.
 */
final class BulkStartOutcome extends JournalDto
{
    /**
     * @param  list<StartedJob>  $started
     * @param  list<RefusedJob>  $refused
     */
    public function __construct(public readonly array $started, public readonly array $refused) {}

    /**
     * What came of each job, with those that started apart from those that did not.
     *
     * @param  list<StartedJob|RefusedJob>  $outcomes
     * @return self
     */
    public static function of(array $outcomes): self
    {
        $started = array_filter($outcomes, static fn (object $outcome): bool => $outcome instanceof StartedJob);
        $refused = array_filter($outcomes, static fn (object $outcome): bool => $outcome instanceof RefusedJob);

        return new self(array_values($started), array_values($refused));
    }
}
