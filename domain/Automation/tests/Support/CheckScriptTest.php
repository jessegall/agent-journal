<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use Domain\Automation\Support\CheckScript;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckScript::class)]
final class CheckScriptTest extends EngineTestCase
{
    /**
     * The id of the secret in the commands.
     */
    private const string ID = '01jbbbbbbbbbbbbbbbbbbbbbbb';

    /**
     * What stands for the secret in the commands.
     */
    private const string TOKEN = '[[key-of-the-server]]';

    #[TestWith(['printf %s ID'])]
    #[TestWith(['printf %s "ID"'])]
    #[TestWith(["printf %s 'ID'"])]
    #[TestWith(['printf %s "it\'s \\"ID"', 'it\'s "'])]
    public function test_the_value_reaches_the_program_whole_whatever_quotes_stand_around_its_token(
        string $command,
        string $before = '',
    ): void {
        $value = 'a "b" $(touch /tmp/no) \'c\' \\ d';
        $folder = $this->temporaryFolder();

        file_put_contents("{$folder}/".self::ID, $value);

        $script = new CheckScript(str_replace('ID', self::TOKEN, $command), [self::TOKEN => self::ID]);
        $source = str_replace(CheckScript::FOLDER.'/secrets', $folder, $script->source());

        $this->assertSame([self::ID], $script->secretIds());
        $this->assertStringNotContainsString($value, $source);
        $this->assertSame($before.$value, Process::run(['sh', '-c', $source])->output());
    }

    public function test_a_value_and_each_line_of_it_show_as_the_token_in_what_the_command_printed(): void
    {
        $values = [self::ID => "first-line-of-key\nsecond-line-of-key\n"];

        $script = new CheckScript('login', [self::TOKEN => self::ID]);
        $masked = $script->masked('got second-line-of-key and nothing else', $values);

        $this->assertSame('got '.self::TOKEN.' and nothing else', $masked);
    }

    /**
     * An empty folder that is gone after the test.
     */
    private function temporaryFolder(): string
    {
        $folder = sys_get_temp_dir().'/check-script-'.bin2hex(random_bytes(6));

        mkdir($folder);

        $this->beforeApplicationDestroyed(static function () use ($folder): void {
            Process::run(['rm', '-rf', $folder]);
        });

        return $folder;
    }
}
