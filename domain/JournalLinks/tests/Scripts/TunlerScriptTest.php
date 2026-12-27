<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsSignInLines;

/**
 * The functions that find a sign-in of the tunler program in a made-up home folder.
 */
#[TestSubject('domain/JournalLinks/resources/sign-ins/lib/tunler.sh')]
final class TunlerScriptTest extends EngineTestCase
{
    use RunsSignInLines;

    public function test_every_sign_in_of_tunler_has_a_line_without_its_secret(): void
    {
        $this->writeTunlerFile([
            'a.example' => [
                'user' => 'ada',
                'secret' => 'secret-of-ada',
            ],
            'b.example' => [
                'email' => 'smith@b.example',
                'secret' => 'secret-of-smith',
            ],
        ]);

        $this->assertSame("ada\ta.example\nsmith@b.example\tb.example\n", $this->outputOf('list_sign_ins'));
        $this->assertSame("secret-of-smith\n", $this->outputOf('print_key 2'));
    }

    public function test_a_name_that_is_no_name_is_left_out_and_shifts_no_key(): void
    {
        $this->writeTunlerFile([
            '$(touch hacked)' => [
                'user' => 'ada',
                'secret' => 'one',
            ],
            'a.example' => [
                'user' => "ada\n\e[2Jroot",
                'secret' => 'two',
            ],
            'b.example' => [
                'user' => 'smith',
                'secret' => "three\nfour",
            ],
            'c.example' => [
                'user' => 'smith',
                'secret' => 'five',
            ],
        ]);

        $this->assertSame("smith\tc.example\n", $this->outputOf('list_sign_ins'));
        $this->assertSame("five\n", $this->outputOf('print_key 1'));
    }

    public function test_a_machine_without_the_program_gives_nothing(): void
    {
        $this->assertSame('', $this->outputOf('list_sign_ins'));
    }

    /**
     * The output of a function of the script.
     */
    private function outputOf(string $function): string
    {
        $shared = File::get(base_path('resources/sign-ins/lib/config-folder.sh'));
        $script = File::get(base_path('domain/JournalLinks/resources/sign-ins/lib/tunler.sh'));

        $run = $this->runInHome("set -eu\n{$shared}\n{$script}\n{$function}\n");

        $this->assertSame(0, $run->exitCode(), $run->errorOutput());
        $this->assertSame('', $run->errorOutput());

        return $run->output();
    }

    /**
     * Writes the settings of the tunler program.
     *
     * @param  array<string, array<string, string>>  $hosts
     */
    private function writeTunlerFile(array $hosts): void
    {
        $this->writeInHome('.config/tunler/config.json', json_encode(['hosts' => $hosts], JSON_THROW_ON_ERROR));
    }
}
