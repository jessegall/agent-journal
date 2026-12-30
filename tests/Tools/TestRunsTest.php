<?php

declare(strict_types=1);

namespace Tests\Tools;

use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('tests/bin/test-runs.php')]
final class TestRunsTest extends EngineTestCase
{
    public function test_a_command_whose_output_is_kept_and_that_fails_says_what_it_printed(): void
    {
        $code = <<<'PHP'
            require 'tests/bin/test-runs.php';
            run(['php', '-r', 'echo "The real reason."; exit(3);'], getenv(), getcwd(), true);
            PHP;

        $result = Process::path(base_path())->run(['php', '-r', $code]);

        $this->assertFalse($result->successful());
        $this->assertStringContainsString('failed with exit code 3', $result->output().$result->errorOutput());
        $this->assertStringContainsString('The real reason.', $result->output().$result->errorOutput());
    }
}
