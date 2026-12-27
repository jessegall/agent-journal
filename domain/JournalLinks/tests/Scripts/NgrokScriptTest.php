<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Scripts;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsSignInLines;

/**
 * The functions that find the key of the ngrok program in a made-up home folder.
 */
#[TestSubject('domain/JournalLinks/resources/sign-ins/lib/ngrok.sh')]
final class NgrokScriptTest extends EngineTestCase
{
    use RunsSignInLines;

    #[TestWith(['version: "2"'."\n".'authtoken: key_1'."\n", 'key_1'])]
    #[TestWith(['version: 3'."\n".'agent:'."\n".'    authtoken: "key_1"'."\n", 'key_1'])]
    #[TestWith(["authtoken: 'key_1' # mine\n", 'key_1'])]
    #[TestWith(["# authtoken: key_1\n", ''])]
    #[TestWith(["authtoken: \$(touch hacked)\n", ''])]
    public function test_the_key_of_ngrok_is_found_as_its_file_writes_it(string $file, string $key): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', $file);

        $this->assertSame($key === '' ? '' : "\t\n", $this->outputOf('list_sign_ins'));
        $this->assertSame($key, trim($this->outputOf('print_key 1')));
    }

    public function test_the_settings_of_an_older_ngrok_are_found_too(): void
    {
        $this->writeInHome('.ngrok2/ngrok.yml', "authtoken: key_1\n");

        $this->assertSame("key_1\n", $this->outputOf('print_key 1'));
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
        $script = File::get(base_path('domain/JournalLinks/resources/sign-ins/lib/ngrok.sh'));

        $run = $this->runInHome("set -eu\n{$shared}\n{$script}\n{$function}\n");

        $this->assertSame(0, $run->exitCode(), $run->errorOutput());
        $this->assertSame('', $run->errorOutput());

        return $run->output();
    }
}
