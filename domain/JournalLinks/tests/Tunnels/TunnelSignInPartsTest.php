<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use App\Engine\SignIns\Contracts\SignInLine;
use Domain\JournalLinks\Tunnels\Ngrok;
use Domain\JournalLinks\Tunnels\Tunler;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsSignInLines;

/**
 * What the shell parts of the services find on a machine.
 */
#[Tests(Tunler::class)]
#[Tests(Ngrok::class)]
final class TunnelSignInPartsTest extends EngineTestCase
{
    use RunsSignInLines;

    public function test_every_sign_in_of_tunler_has_a_line_without_its_secret(): void
    {
        $this->writeTunlerFile([
            'a.example' => ['user' => 'ada', 'secret' => 'secret-of-ada'],
            'b.example' => ['email' => 'smith@b.example', 'secret' => 'secret-of-smith'],
        ]);

        $this->assertSame("ada\ta.example\nsmith@b.example\tb.example\n", $this->outputOf(Tunler::class, 'list_sign_ins'));
        $this->assertSame("secret-of-smith\n", $this->outputOf(Tunler::class, 'print_key 2'));
    }

    public function test_a_name_that_is_no_name_is_left_out_and_shifts_no_key(): void
    {
        $this->writeTunlerFile([
            '$(touch hacked)' => ['user' => 'ada', 'secret' => 'one'],
            'a.example' => ['user' => "ada\n\e[2Jroot", 'secret' => 'two'],
            'b.example' => ['user' => 'smith', 'secret' => "three\nfour"],
            'c.example' => ['user' => 'smith', 'secret' => 'five'],
        ]);

        $this->assertSame("smith\tc.example\n", $this->outputOf(Tunler::class, 'list_sign_ins'));
        $this->assertSame("five\n", $this->outputOf(Tunler::class, 'print_key 1'));
    }

    #[TestWith(['version: "2"'."\n".'authtoken: key_1'."\n", 'key_1'])]
    #[TestWith(['version: 3'."\n".'agent:'."\n".'    authtoken: "key_1"'."\n", 'key_1'])]
    #[TestWith(["authtoken: 'key_1' # mine\n", 'key_1'])]
    #[TestWith(["# authtoken: key_1\n", ''])]
    #[TestWith(["authtoken: \$(touch hacked)\n", ''])]
    public function test_the_key_of_ngrok_is_found_as_its_file_writes_it(string $file, string $key): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', $file);

        $this->assertSame($key === '' ? '' : "\t\n", $this->outputOf(Ngrok::class, 'list_sign_ins'));
        $this->assertSame($key, trim($this->outputOf(Ngrok::class, 'print_key 1')));
    }

    public function test_the_settings_of_an_older_ngrok_are_found_too(): void
    {
        $this->writeInHome('.ngrok2/ngrok.yml', "authtoken: key_1\n");

        $this->assertSame("key_1\n", $this->outputOf(Ngrok::class, 'print_key 1'));
    }

    #[TestWith([Tunler::class])]
    #[TestWith([Ngrok::class])]
    public function test_a_machine_without_the_program_gives_nothing(string $service): void
    {
        $this->assertSame('', $this->outputOf($service, 'list_sign_ins'));
    }

    /**
     * What a function of the part of the service prints.
     *
     * @param  class-string<SignInLine>  $service
     * @param  string  $function
     * @return string
     */
    private function outputOf(string $service, string $function): string
    {
        $shared = File::get(base_path('resources/sign-ins/config-folder.sh'));
        $part = File::get($this->app->make($service)->script());

        $run = $this->runInHome("set -eu\n{$shared}\n{$part}\n{$function}\n");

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
