<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\AddRunSubjects\AddRunSubjectsCommand;
use App\Engine\Sessions\Commands\ForgetRunSubjects\ForgetRunSubjectsCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetRunSubjectsCommand::class)]
final class ForgetRunSubjectsTest extends EngineTestCase
{
    public function test_a_turn_that_starts_anew_counts_only_for_what_its_run_works_for(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');

        $this->dispatch(new AddRunSubjectsCommand($run->id, ['another chat']));
        $this->dispatch(new ForgetRunSubjectsCommand($run->id));

        $this->assertSame([$run->subject], $run->refresh()->subjects());
    }
}
