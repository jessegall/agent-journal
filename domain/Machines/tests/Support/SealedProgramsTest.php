<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use Domain\Machines\Jobs\FetchProgram;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Support\SealedPrograms;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SealedPrograms::class)]
final class SealedProgramsTest extends EngineTestCase
{
    public function test_a_refused_release_is_fetched_again_after_a_minute_or_at_once_for_a_person(): void
    {
        Queue::fake([FetchProgram::class]);
        $programs = $this->app->make(SealedPrograms::class);
        $version = $this->app->make(ProgramDownload::class)->version();

        $programs->fetch();
        $this->assertFalse($programs->isRefused());

        MachineProgram::refuse($version, 'download');
        $this->assertTrue($programs->isRefused());

        $this->travel(59)->seconds();
        $programs->fetch();
        Queue::assertPushed(FetchProgram::class, 1);

        $this->travel(1)->seconds();
        $programs->fetch();
        Queue::assertPushed(FetchProgram::class, 2);
        $this->assertFalse($programs->isRefused());

        MachineProgram::refuse($version, 'download');
        $programs->fetchAgain();
        Queue::assertPushed(FetchProgram::class, 3);
    }
}
