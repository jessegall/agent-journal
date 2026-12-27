<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The journal command when somebody asks for its help or version. It gets no folder of a journal here, without which it
 * can start nothing.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/show-help.sh')]
final class ShowHelpScriptTest extends EngineTestCase
{
    /**
     * The commit of the journal the files of the command come from.
     */
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private string $client;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir().'/help-'.Str::random(8);
        $this->client = "{$root}/".self::COMMIT;

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        foreach (File::lines(base_path('installer/client-files.txt'))->filter() as $line) {
            [$name, $path] = explode("\t", $line);

            File::ensureDirectoryExists(dirname("{$this->client}/{$name}"));
            File::copy(base_path($path), "{$this->client}/{$name}");
        }
    }

    /**
     * @param  list<string>  $words
     */
    #[TestWith([['--help']])]
    #[TestWith([['-h']])]
    #[TestWith([['claude', '--help']])]
    public function test_asking_for_help_prints_the_words_of_the_command_and_starts_nothing(array $words): void
    {
        $asked = $this->journal($words);

        $this->assertSame('', $asked->errorOutput());
        $this->assertSame(0, $asked->exitCode());
        $this->assertStringStartsWith(__('terminals.terminal_texts.launcher.help.start'), $asked->output());
        $this->assertStringContainsString(__('terminals.terminal_texts.launcher.help.words'), $asked->output());
    }

    #[TestWith(['--version'])]
    #[TestWith(['-V'])]
    public function test_asking_for_the_version_names_the_commit_of_its_files(string $word): void
    {
        $version = __('terminals.terminal_texts.launcher.version', ['version' => '0123456']);

        $this->assertSame("{$version}\n", $this->journal([$word])->output());
    }

    /**
     * The command with the words behind it.
     *
     * @param  list<string>  $words
     * @return ProcessResult
     */
    private function journal(array $words): ProcessResult
    {
        return Process::env(['JOURNAL_BUNDLE' => $this->client])->run(['sh', "{$this->client}/launcher.sh", ...$words]);
    }
}
