<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script in the agent image that proves a program is found under its name and runs, run for real.
 *
 * @see AgentImageBuilder
 */
#[ScriptTest('app/Drivers/resources/journal-check-program.sh')]
final class CommandProofScriptTest extends EngineTestCase
{
    /**
     * The script.
     */
    private const string SCRIPT = 'app/Drivers/resources/journal-check-program.sh';

    public function test_a_name_that_leads_to_its_file_runs_with_its_arguments(): void
    {
        $folder = $this->imageFolder('agent');

        $result = $this->probe($folder, 'demo', "{$folder}/programs/demo");

        $this->assertSame(0, $result->exitCode());
        $this->assertSame("{$folder}/bin/demo\ndemo --version\n", $result->output());
    }

    public function test_a_name_another_program_takes_first_is_refused(): void
    {
        $folder = $this->imageFolder('agent');

        $result = $this->probe($folder, 'demo', "{$folder}/programs/other");

        $this->assertSame(1, $result->exitCode());
        $this->assertSame("{$folder}/bin/demo\n", $result->output());
    }

    public function test_a_name_nothing_offers_is_refused_with_an_empty_first_line(): void
    {
        $folder = $this->imageFolder('agent');

        $result = $this->probe($folder, 'unknown-program', "{$folder}/programs/demo");

        $this->assertSame(1, $result->exitCode());
        $this->assertSame("\n", $result->output());
    }

    public function test_a_name_expected_only_by_its_name_runs_wherever_the_path_leads(): void
    {
        $folder = $this->imageFolder('agent');

        $result = $this->probe($folder, 'demo', 'demo');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame("{$folder}/bin/demo\ndemo --version\n", $result->output());
    }

    public function test_a_name_expected_only_by_its_name_is_refused_when_nothing_offers_it(): void
    {
        $folder = $this->imageFolder('agent');

        $result = $this->probe($folder, 'unknown-program', 'unknown-program');

        $this->assertSame(1, $result->exitCode());
        $this->assertSame("\n", $result->output());
    }

    public function test_an_image_that_runs_as_another_user_is_refused(): void
    {
        $folder = $this->imageFolder('root');

        $this->assertSame(1, $this->probe($folder, 'demo', "{$folder}/programs/demo")->exitCode());
    }

    /**
     * Runs the script for the name, as an image with the folder's programs on its path does.
     */
    private function probe(string $folder, string $name, string $expected): ProcessResult
    {
        return Process::env(['PATH' => "{$folder}/bin:/usr/bin:/bin"])->run([
            'sh',
            base_path(self::SCRIPT),
            $name,
            $expected,
            '--version',
        ]);
    }

    /**
     * A folder with a linked program, the hook relay and the user an image runs as.
     */
    private function imageFolder(string $user): string
    {
        $folder = sys_get_temp_dir().'/check-program-'.Str::random(8);
        $demo = "{$folder}/programs/demo";

        File::ensureDirectoryExists("{$folder}/bin");
        File::ensureDirectoryExists("{$folder}/programs");

        File::put($demo, "#!/bin/sh\necho \"demo \$*\"\n");
        File::put("{$folder}/programs/other", '');
        File::put("{$folder}/bin/id", "#!/bin/sh\necho {$user}\n");
        File::put("{$folder}/bin/journal-hook", "#!/bin/sh\n");

        File::chmod($demo, 0755);
        File::chmod("{$folder}/bin/id", 0755);
        File::chmod("{$folder}/bin/journal-hook", 0755);

        File::link($demo, "{$folder}/bin/demo");

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }
}
