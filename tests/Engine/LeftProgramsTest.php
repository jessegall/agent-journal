<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeftPrograms\LeftPrograms;

#[TestSubject(LeftPrograms::class)]
final class LeftProgramsTest extends EngineTestCase
{
    public function test_a_program_that_left_its_parent_behind_is_ended_and_this_run_is_not(): void
    {
        $id = (int) Process::run(['sh', '-c', 'sleep 60 > /dev/null 2>&1 & echo $!'])->throw()->output();

        $this->assertTrue(posix_kill($id, 0));
        $this->assertGreaterThanOrEqual(1, LeftPrograms::end());
        $this->assertFalse($this->isRunning($id));
        $this->assertSame(0, LeftPrograms::end());
    }

    public function test_a_program_of_another_run_that_goes_on_is_left_alone(): void
    {
        $other = Process::env([LeftPrograms::MARK => '1'])->start(['sleep', '60']);

        LeftPrograms::end();

        $this->assertTrue($other->running());

        $other->signal(SIGKILL);
    }

    /**
     * Whether the program runs; one that ended and that nobody waited for does not.
     */
    private function isRunning(int $id): bool
    {
        $status = (string) @file_get_contents("/proc/{$id}/stat");

        return $status !== '' && ! str_contains($status, ') Z ');
    }
}
