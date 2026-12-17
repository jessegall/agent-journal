<?php

declare(strict_types=1);

namespace Tests\Engine\ShellWrapping;

use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
use App\Engine\Shell\Wrapping\LineWrapper;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

#[EngineTest(LineWrapper::class)]
final class LineWrapperTest extends EngineTestCase
{
    /**
     * The unclosed.
     */
    private const string UNCLOSED = 'echo "unclosed';

    /**
     * The bearer header.
     */
    private const string BEARER_HEADER = 'Authorization: Bearer the-token';

    /**
     * The script.
     */
    private const string SCRIPT = 'app/Drivers/resources/journal-segment.sh';

    /**
     * The sample cat.
     */
    private const string SAMPLE_CAT = 'cat notes.md';

    /**
     * The sample grep.
     */
    private const string SAMPLE_GREP = 'grep -c TODO';

    /**
     * Lines and the line they become, with each segment id written as <id>.
     *
     * @return array<string, array{string, string}>
     */
    public static function lines(): array
    {
        return [
            'one program' => [
                'ls -la',
                'journal-segment <id> ls -la',
            ],
            'a pipeline' => [
                'cat notes.md | grep TODO',
                'journal-segment <id> cat notes.md | journal-segment <id> grep TODO',
            ],
            'a chain' => [
                'npm ci && npm test',
                'journal-segment <id> npm ci && journal-segment <id> npm test',
            ],
            'assignments stay before the wrapper' => [
                'FOO=1 BAR=2 make',
                'FOO=1 BAR=2 journal-segment <id> make',
            ],
            'a built-in that changes the shell stays as it is' => [
                'cd src && ls',
                'cd src && journal-segment <id> ls',
            ],
            'export and source stay as they are' => [
                'export A=1; source env.sh; env',
                'export A=1; source env.sh; journal-segment <id> env',
            ],
            'redirects stay where they are' => [
                'make > build.log 2>&1',
                'journal-segment <id> make > build.log 2>&1',
            ],
            'a subshell and a group' => [
                '(cd a && make) && { echo done; }',
                '(cd a && journal-segment <id> make) && { journal-segment <id> echo done; }',
            ],
            'a background job runs in a session of its own' => [
                'sleep 5 & wait',
                'journal-segment --detach <id> sleep 5 & wait',
            ],
            'a detached job keeps its redirects' => [
                'nohup make > build.log 2>&1 &',
                'journal-segment --detach <id> nohup make > build.log 2>&1 &',
            ],
            'a segment of only assignments stays as it is' => [
                'A=1',
                'A=1',
            ],
            'a program that is not written out stays as it is' => [
                '$TOOL --version',
                '$TOOL --version',
            ],
            'a here document keeps its body' => [
                "cat <<'EOF'\nhello\nEOF",
                "journal-segment <id> cat <<'EOF'\nhello\nEOF",
            ],
        ];
    }

    #[DataProvider('lines')]
    public function test_each_segment_that_runs_a_program_starts_with_the_wrapper(string $source, string $wrapped): void
    {
        $line = $this->wrap($source);

        $this->assertSame($wrapped, $this->withoutIds($line));
    }

    public function test_each_wrapped_segment_has_a_distinct_id_and_its_text(): void
    {
        $line = $this->wrap('cat notes.md | grep -c TODO');

        $this->assertCount(2, $line->segments);
        $this->assertNotSame($line->segments[0]->id, $line->segments[1]->id);
        $this->assertSame(self::SAMPLE_CAT, $line->segments[0]->text);
        $this->assertSame(self::SAMPLE_GREP, $line->segments[1]->text);

        $wrapped = LineWrapper::WRAPPER." {$line->segments[1]->id} grep";

        $this->assertStringContainsString($wrapped, $line->source);
    }

    public function test_a_line_that_is_not_complete_stays_as_it_is(): void
    {
        $line = $this->wrap(self::UNCLOSED);

        $this->assertFalse($line->isWrapped());
        $this->assertSame(self::UNCLOSED, $line->source);
    }

    public function test_the_wrapper_script_reports_the_start_and_stop_and_keeps_the_exit_code(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/origin", "http://journal.test\n");

        $run = $this->runScript($folder, ['seg_1', 'sh', '-c', 'echo out; exit 3']);

        $this->assertSame(3, $run->exitCode());
        $this->assertSame("out\n", $run->output());

        $calls = File::get("{$folder}/curl.log");

        $this->assertSame(2, substr_count($calls, 'http://journal.test/shell-segments/seg_1'));
        $this->assertStringContainsString('{"signal":"started","at":', $calls);
        $this->assertStringContainsString('{"signal":"stopped","exitCode":3,"at":', $calls);
        $this->assertStringContainsString(self::BEARER_HEADER, $calls);
    }

    public function test_the_wrapper_script_runs_the_segment_unreported_without_the_journals_address(): void
    {
        $folder = $this->scriptFolder();

        $run = $this->runScript($folder, ['seg_2', 'sh', '-c', 'exit 0']);

        $this->assertSame(0, $run->exitCode());
        $this->assertFalse(File::exists("{$folder}/curl.log"));
    }

    /**
     * A folder with a curl that writes its arguments and standard input to curl.log instead of sending anything.
     */
    private function scriptFolder(): string
    {
        $folder = sys_get_temp_dir().'/segment-wrapper-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");
        File::put("{$folder}/bin/curl", "#!/bin/sh\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");
        File::chmod("{$folder}/bin/curl", 0755);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * Runs the wrapper script with the folder's curl, origin file and a token.
     *
     * @param  string  $folder
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function runScript(string $folder, array $arguments): ProcessResult
    {
        $environment = [
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'the-token',
        ];

        return Process::env($environment)->run(['sh', base_path(self::SCRIPT), ...$arguments]);
    }

    /**
     * The line the wrapper makes of a source.
     */
    private function wrap(string $source): WrappedLine
    {
        $line = $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash);

        return $this->app->make(LineWrapper::class)->wrap($line);
    }

    /**
     * The wrapped source with every segment id written as <id>.
     */
    private function withoutIds(WrappedLine $line): string
    {
        $source = $line->source;

        foreach ($line->segments as $segment) {
            $source = str_replace($segment->id, '<id>', $source);
        }

        return $source;
    }
}
