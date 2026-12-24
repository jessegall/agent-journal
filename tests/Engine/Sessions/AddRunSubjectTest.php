<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddRunSubjectCommand::class)]
final class AddRunSubjectTest extends EngineTestCase
{
    public function test_a_turn_counts_once_for_everything_that_reached_it_and_first_for_what_it_began_with(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');
        $began = $run->subject;

        foreach (['another chat', $began, 'another chat'] as $subject) {
            $this->dispatch(new AddRunSubjectCommand($run->id, $subject));
        }

        $this->assertSame([$began, 'another chat'], $run->refresh()->subjects());
    }
}
