<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * The shell reads the installer from a pipe, line by line. A script that copies that input can end the shell of a Mac
 * halfway an install, so none that runs in one does.
 */
#[WalkerTest]
final class PipedInstallerTest extends EngineTestCase
{
    public function test_no_script_of_an_install_copies_its_input(): void
    {
        $scripts = [
            base_path('install.sh'),
            base_path('scripts/lib/installation.sh'),
            ...File::glob(base_path('installer/lib/*.sh')),
        ];

        foreach ($scripts as $script) {
            $text = File::get($script);

            $this->assertDoesNotMatchRegularExpression('/<&\d/', $text, $script);
            $this->assertStringNotContainsString('run_limited', $text, $script);
        }
    }

    public function test_a_log_that_is_not_there_yet_adds_nothing_and_no_error_to_the_details(): void
    {
        $folder = sys_get_temp_dir().'/details-'.Str::random(8);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/log", "one\n");

        $function = Str::between(File::get(base_path('install.sh')), "\nprint_new_lines() {", "\n}\n");
        $script = "print_new_lines() {{$function}\n}\n".'print_new_lines "$1/none" 0; print_new_lines "$1/none" 3; '
            .'print_new_lines "$1/log" 0';

        $result = Process::run(['sh', '-c', $script, 'install.sh', $folder]);

        File::deleteDirectory($folder);

        $this->assertSame("0\n3\n4\n", $result->output());
        $this->assertSame("one\n", $result->errorOutput());
    }
}
