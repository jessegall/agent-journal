<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Jobs;

use Domain\Machines\Jobs\FetchProgram;
use Domain\Machines\Jobs\FetchWantedProgram;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchWantedProgram::class)]
final class FetchWantedProgramTest extends EngineTestCase
{
    use OffersProcessLines;

    public function test_an_open_line_queues_the_new_release_once(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->offerProcessLine();
        Queue::fake([FetchProgram::class]);

        $this->app->call([new FetchWantedProgram(), 'handle']);
        $this->app->call([new FetchWantedProgram(), 'handle']);

        Queue::assertPushed(FetchProgram::class, 1);
    }

    public function test_a_journal_without_a_machine_or_open_line_does_not_fetch(): void
    {
        Queue::fake([FetchProgram::class]);

        $this->app->call([new FetchWantedProgram(), 'handle']);

        Queue::assertNotPushed(FetchProgram::class);
    }
}
