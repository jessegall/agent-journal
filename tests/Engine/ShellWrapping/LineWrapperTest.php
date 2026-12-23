<?php

declare(strict_types=1);

namespace Tests\Engine\ShellWrapping;

use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Wrapping\Dto\WrappedLine;
use App\Engine\Shell\Wrapping\LineWrapper;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(LineWrapper::class)]
final class LineWrapperTest extends EngineTestCase
{
    /**
     * The unclosed.
     */
    private const string UNCLOSED = 'echo "unclosed';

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
            'one program' => ['ls -la', 'journal-command-executor <id> ls -la'],
            'a pipeline' => [
                'cat notes.md | grep TODO',
                'journal-command-executor <id> cat notes.md | journal-command-executor <id> grep TODO',
            ],
            'a chain' => [
                'npm ci && npm test',
                'journal-command-executor <id> npm ci && journal-command-executor <id> npm test',
            ],
            'assignments stay before the wrapper' => [
                'FOO=1 BAR=2 make',
                'FOO=1 BAR=2 journal-command-executor <id> make',
            ],
            'a built-in that changes the shell stays as it is' => [
                'cd src && ls',
                'cd src && journal-command-executor <id> ls',
            ],
            'export and source stay as they are' => [
                'export A=1; source env.sh; env',
                'export A=1; source env.sh; journal-command-executor <id> env',
            ],
            'redirects stay where they are' => [
                'make > build.log 2>&1',
                'journal-command-executor <id> make > build.log 2>&1',
            ],
            'a subshell and a group' => [
                '(cd a && make) && { echo done; }',
                '(cd a && journal-command-executor <id> make) && { journal-command-executor <id> echo done; }',
            ],
            'a background job runs in a session of its own' => [
                'sleep 5 & wait',
                'journal-command-executor --detach <id> sleep 5 & wait',
            ],
            'a detached job keeps its redirects' => [
                'nohup make > build.log 2>&1 &',
                'journal-command-executor --detach <id> nohup make > build.log 2>&1 &',
            ],
            'a segment of only assignments stays as it is' => ['A=1', 'A=1'],
            'a program that is not written out stays as it is' => ['$TOOL --version', '$TOOL --version'],
            'a here document keeps its body' => [
                "cat <<'EOF'\nhello\nEOF",
                "journal-command-executor <id> cat <<'EOF'\nhello\nEOF",
            ],
        ];
    }

    #[DataProvider('lines')]
    public function test_each_segment_that_runs_a_driver_starts_with_the_wrapper(string $source, string $wrapped): void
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

    public function test_every_segment_of_a_line_with_a_secret_names_it_and_one_that_pipes_on_says_so(): void
    {
        $id = '01jbbbbbbbbbbbbbbbbbbbbbbb';
        $line = $this->wrap("printf '%s' '[[secret:{$id}]]' | login --stdin; ls");
        $secrets = "{$this->nameOf($line)} JOURNAL_LINE_SECRETS='{$id}'";
        $wrapper = LineWrapper::WRAPPER;

        $this->assertSame(implode('', [
            "{$secrets} JOURNAL_LINE_PIPED=yes {$wrapper} {$line->segments[0]->id} printf '%s' '[[secret:{$id}]]' | ",
            "{$secrets} {$wrapper} {$line->segments[1]->id} login --stdin; ",
            "{$secrets} {$wrapper} {$line->segments[2]->id} ls",
        ]), $line->source);
    }

    public function test_every_segment_of_a_line_that_fills_in_no_secrets_says_so_with_a_token_or_without(): void
    {
        $token = '[[secret:01jbbbbbbbbbbbbbbbbbbbbbbb]]';
        $read = $this->app->make(ShellLineReader::class)->read("echo '{$token}'; ls", ShellDialect::Bash);
        $line = $this->app->make(LineWrapper::class)->wrap($read, fillsSecrets: false);
        $wrapper = "{$this->nameOf($line)} JOURNAL_LINE_LITERAL=yes ".LineWrapper::WRAPPER;

        $this->assertSame(
            "{$wrapper} {$line->segments[0]->id} echo '{$token}'; {$wrapper} {$line->segments[1]->id} ls",
            $line->source,
        );
    }

    public function test_a_line_that_is_not_complete_stays_as_it_is(): void
    {
        $line = $this->wrap(self::UNCLOSED);

        $this->assertFalse($line->isWrapped());
        $this->assertSame(self::UNCLOSED, $line->source);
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
     * The wrapped source with every segment id written as <id>, and without the name of the line, the same before each wrapper.
     */
    private function withoutIds(WrappedLine $line): string
    {
        $source = str_replace("{$this->nameOf($line)} ".LineWrapper::WRAPPER, LineWrapper::WRAPPER, $line->source);

        foreach ($line->segments as $segment) {
            $source = str_replace($segment->id, '<id>', $source);
        }

        return $source;
    }

    /**
     * The word that names the line before each wrapper: the id of its first segment and the process of the shell.
     */
    private function nameOf(WrappedLine $line): string
    {
        return $line->segments === [] ? '' : "JOURNAL_LINE={$line->segments[0]->id}.\$\$";
    }
}
