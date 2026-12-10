<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Unit\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Enums\PageData;
use Domain\Sequences\Events\SequenceDefined;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsListSubjects;

/**
 * A defined sequence refreshes the sequences list; a reached step refreshes the runs and never the definitions.
 */
final class SequencesListSubjectsTest extends TestCase
{
    use AssertsListSubjects;

    public function test_a_defined_sequence_refreshes_the_sequences_list(): void
    {
        $fact = new SequenceDefined('sequence');

        $this->assertChangesOnlyLists($fact, PageData::Sequences);
    }

    public function test_a_reached_step_refreshes_only_the_runs_list(): void
    {
        $fact = new SequenceStepReached('run', ActorReference::forAgent('agent'), 2);

        $this->assertChangesOnlyLists($fact, PageData::SequenceRuns);
    }
}
