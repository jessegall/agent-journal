<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The program that stands before docker for the commands of an agent: the line it gives the real docker, and the record
 * by which the journal reaches the container again.
 */
#[TestSubject('resources/terminal/programs/docker')]
final class DockerProgramScriptTest extends EngineTestCase
{
    /**
     * The id of the command that calls docker.
     */
    private const string COMMAND = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    /**
     * The labels a container of the command gets, and those that name its chat and its folder.
     */
    private const string LABEL = '--label journal.segment='.self::COMMAND.' '.self::MACHINE;

    private const string MACHINE = '--label journal.machine=<machine>';

    private const string PLACE = '--label journal.chat=<chat> --label journal.folder=<folder>';

    /**
     * The folder with a docker that prints the words it gets, and with the records.
     */
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/docker-program-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/chat/commands");
        File::put("{$this->folder}/bin/docker", "#!/bin/sh\nprintf '%s\\n' \"\$*\"\n");
        File::chmod("{$this->folder}/bin/docker", 0755);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    /**
     * Lines of docker, what the real docker gets, and the record: its way and the words that reach the container.
     *
     * @return iterable<string, array{line: string, given: string, record: string}>
     */
    public static function lines(): iterable
    {
        $mark = '-e JOURNAL_SEGMENT';
        $shell = '--privileged -u 0';

        yield 'exec' => [
            'line' => 'exec app ls -d x',
            'given' => "exec {$mark} app ls -d x",
            'record' => "shell docker exec -i {$shell} app",
        ];

        yield 'exec of another docker with options before the container' => [
            'line' => '-H tcp://x exec -itu root -w /app -e A=b app ls',
            'given' => "-H tcp://x exec {$mark} -itu root -w /app -e A=b app ls",
            'record' => "shell docker -H tcp://x exec -i {$shell} app",
        ];

        yield 'exec of a service' => [
            'line' => 'compose -f a.yml exec --index 2 -T web php artisan',
            'given' => "compose -f a.yml exec {$mark} --index 2 -T web php artisan",
            'record' => "shell docker compose -f a.yml exec -T --index 2 {$shell} web",
        ];

        yield 'exec in a container of a container' => [
            'line' => 'exec outer docker exec -i inner ls',
            'given' => "exec {$mark} outer docker exec {$mark} -i inner ls",
            'record' => "shell docker exec -i {$shell} outer docker exec -i {$shell} inner",
        ];

        yield 'run' => [
            'line' => 'run --rm image ls',
            'given' => 'run '.self::LABEL.' --cpu-shares 256 --oom-score-adj 800 '.self::PLACE.' --rm image ls',
            'record' => 'containers docker',
        ];

        yield 'run of a service' => [
            'line' => 'compose run --rm -e A=1 web ls',
            'given' => 'compose run --rm -e A=1 '.self::LABEL.' '.self::PLACE.' web ls',
            'record' => 'containers docker',
        ];

        yield 'run of a service that goes on by itself' => [
            'line' => 'compose run -dT web ls',
            'given' => 'compose run -dT '.self::MACHINE.' '.self::PLACE.' web ls',
            'record' => '',
        ];

        yield 'a network' => [
            'line' => 'network create --driver bridge tests',
            'given' => 'network create --label journal.folder=<folder> --driver bridge tests',
            'record' => '',
        ];

        yield 'a line that starts nothing' => ['line' => 'ps -a', 'given' => 'ps -a', 'record' => ''];
    }

    #[DataProvider('lines')]
    public function test_a_line_of_docker_marks_what_it_starts_and_records_how_to_reach_it(
        string $line,
        string $given,
        string $record,
    ): void {
        $given = strtr($given, [
            '<machine>' => php_uname('n'),
            '<chat>' => "{$this->folder}/chat",
            '<folder>' => base_path(),
        ]);

        $this->assertSame("{$given}\n", $this->docker($line, ['JOURNAL_SEGMENT' => self::COMMAND]));
        $this->assertSame($record, $this->recordedWords());
    }

    public function test_a_new_container_gets_the_memory_the_journal_gave_unless_the_line_sets_its_own(): void
    {
        $environment = ['JOURNAL_SEGMENT' => self::COMMAND];

        File::put("{$this->folder}/chat/container-memory", "6442450944\n");

        $limited = $this->docker('run --rm image ls', $environment);
        $chosen = $this->docker('run --rm --memory=2g image ls', $environment);

        $this->assertStringContainsString(' --memory 6442450944 --memory-swap 6442450944 ', $limited);
        $this->assertStringEndsWith(" --rm image ls\n", $limited);
        $this->assertStringNotContainsString('6442450944', $chosen);
        $this->assertStringNotContainsString('6442450944', $this->docker('ps -a', $environment));
    }

    public function test_a_line_that_says_when_its_container_ends_keeps_that(): void
    {
        $given = $this->docker('run --oom-score-adj=100 image ls', ['JOURNAL_SEGMENT' => self::COMMAND]);

        $this->assertStringNotContainsString('--oom-score-adj 800', $given);
        $this->assertStringEndsWith(" --oom-score-adj=100 image ls\n", $given);
    }

    public function test_the_docker_of_another_version_of_the_journal_on_the_path_is_passed_over(): void
    {
        $other = "{$this->folder}/other";

        File::ensureDirectoryExists("{$other}/programs");
        File::ensureDirectoryExists("{$other}/lib");
        File::put("{$other}/lib/container-programs.sh", '');
        File::copy(base_path('resources/terminal/programs/docker'), "{$other}/programs/docker");
        File::chmod("{$other}/programs/docker", 0755);

        $environment = ['PATH' => "{$other}/programs:{$this->folder}/bin:".getenv('PATH')];

        $this->assertSame("ps -a\n", $this->docker('ps -a', $environment));
    }

    public function test_docker_outside_a_command_of_the_journal_gets_its_line_as_it_is(): void
    {
        $this->assertSame("exec app ls\n", $this->docker('exec app ls', ['JOURNAL_SEGMENT' => '']));
        $this->assertSame('', $this->recordedWords());
    }

    public function test_a_long_argument_keeps_its_place_without_starting_another_program(): void
    {
        $wrapper = File::get(base_path('resources/terminal/programs/docker'));
        File::put("{$this->folder}/wrapper", str_replace('eval "exec ', 'eval "capture ', $wrapper));

        $script = <<<'SH'
        long=x
        while [ "${#long}" -lt 1048576 ]; do long="$long$long"; done
        capture() {
            [ "$#" -eq 8 ] && [ "$2" = exec ] && [ "$3" = -e ] && [ "$4" = JOURNAL_SEGMENT ] &&
                [ "$5" = app ] && [ "$6" = printf ] && [ "$7" = "$long" ] && [ "$8" = 'last word' ] || exit 1
            printf 'one program\n'
        }
        set -- exec app printf "$long" 'last word'
        . "$WRAPPER"
        SH;

        $result = Process::env([
            'PATH' => "{$this->folder}/bin",
            'WRAPPER' => "{$this->folder}/wrapper",
            'JOURNAL_SEGMENT' => self::COMMAND,
            'JOURNAL_COMMANDS_FOLDER' => '',
        ])->run(['/bin/sh', '-c', $script]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("one program\n", $result->output());
    }

    /**
     * Runs the line and gives the words the real docker got.
     *
     * @param  string  $line
     * @param  array<string, string>  $environment
     * @return string
     */
    private function docker(string $line, array $environment): string
    {
        $command = ['sh', base_path('resources/terminal/programs/docker'), ...explode(' ', $line)];

        return Process::env([
            'PATH' => "{$this->folder}/bin:".getenv('PATH'),
            'JOURNAL_COMMANDS_FOLDER' => "{$this->folder}/chat/commands",
            ...$environment,
        ])->path(base_path())->run($command)->throw()->output();
    }

    /**
     * The record of the container the line reaches last: its way and the words behind it, without the folder it was made
     * in; nothing without a record.
     */
    private function recordedWords(): string
    {
        $files = File::glob("{$this->folder}/chat/commands/".self::COMMAND.'.*');

        $records = array_map(static function (string $file): string {
            $lines = explode("\n", rtrim(File::get($file)));
            $words = array_slice($lines, (int) array_search('--', $lines, true) + 1);

            return implode(' ', [$lines[0], ...$words]);
        }, $files);

        // A container in another one is reached through it, so its record is the longest.
        usort($records, static fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return $records[0] ?? '';
    }
}
