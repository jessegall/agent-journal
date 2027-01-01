<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits;

use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProgramWarmUp::class)]
final class ProgramWarmUpTest extends EngineTestCase
{
    #[TimeLimit(20, 'it starts a whole PHP program that boots the app')]
    public function test_a_run_starts_the_program_before_its_first_test_and_leaves_nothing_behind(): void
    {
        $script = <<<'PHP'
            require 'tests/bootstrap.php';

            echo json_encode([
                get_error_handler() === null,
                get_exception_handler() === null,
                Illuminate\Support\Facades\Facade::getFacadeApplication() === null,
            ]);
            PHP;

        $run = Process::path(base_path())->run([PHP_BINARY, '-r', $script])->throw();

        $this->assertSame('[true,true,true]', $run->output());
        $this->assertStringContainsString('before the first test', $run->errorOutput());
    }
}
