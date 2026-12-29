<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Shell\Contracts\ShellLineReader;
use Domain\Core\Agents\ShellLines\EnvironmentGuard;
use Domain\Core\Agents\ShellLines\ProcessGuard;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Keeps in one file what becomes of each kept command, which the program in Rust has to say the same
 * (rust/hooks/tests/shell_line.rs).
 */
#[TestSubject(UnknownCommandReader::class)]
final class UnknownCommandReaderTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string COMMANDS = 'tests/Engine/Fixtures/ShellCorpus/cases.jsonl';

    private const string FILE = 'tests/Fixtures/ToolCards/lines.json';

    /**
     * Set to write the file anew, after a change of a rule about commands.
     */
    private const string WRITES = 'WRITE_TOOL_CARD_CASES';

    /**
     * In how many batches the kept commands are read, as all in one go takes too long for one test.
     */
    private const int BATCH_COUNT = 4;

    /**
     * Lines that wait, end programs or check a file in every way a line can, and some that only look like it.
     */
    private const array LINES = [
        'sleep 5',
        'sleep 6',
        'sleep 2; sleep 2; sleep 2',
        'sleep 0.5 && ls',
        'sleep 1m',
        'while true; do ls; sleep 1; done',
        'for f in a b; do cat $f; done; sleep 2',
        'until ls a; do echo no; done',
        'if true; then sleep 9; fi',
        'echo "sleep 60"',
        "cat <<'EOF'\nsleep 60\nEOF",
        'ls # sleep 60',
        'pkill node',
        '/usr/bin/pkill -f node',
        'sudo killall Finder',
        'env A=b pkill node',
        'docker exec app pkill node',
        'sh -c "pkill node"',
        "bash -lc 'killall node'",
        "docker exec app sh -c 'pkill node'",
        'kill 4711',
        'kill -9 4711 4712',
        'kill -l',
        'kill -9 -1',
        'kill -- -1',
        'kill $(pgrep node)',
        'kill -9 `lsof -ti :3000`',
        'lsof -ti :3000 | xargs kill',
        'lsof -ti :3000 | xargs kill -9',
        'kill "$PID"',
        'PID=$(pgrep node); kill "$PID"',
        'ps -p 4711 && kill 4711',
        'ps -p 4711; kill "$PID"',
        'ps aux; kill "$PID"',
        'for n in a b; do pkill $n; done',
        'for p in $(pgrep node); do kill $p; done',
        'for p in 1 2; do kill $p; done',
        'if true; then /usr/bin/killall node; fi',
        'while read -r p; do kill -9 "$p"; done < pids.txt',
        '{ pgrep node; } | while read -r p; do kill -9 "$p"; done',
        'echo pkill',
        'grep -rn pkill app',
        'skill list',
        'sh -n install.sh',
        'php -l app/a.php',
        'docker exec app php -l app/a.php',
        'npx eslint src/a.ts',
        'eslint src/a.ts src/b.ts',
        'eslint src',
        'eslint "src/*.ts"',
        'prettier --check --config .prettierrc.json src/a.ts',
        'vendor/bin/pint --test app/a.php',
        'node --check a.js',
        'shellcheck scripts/a.sh',
        'biome check',
        'go test ./... && pkill node',
        'mvn verify; sleep 60',
        'ps eww',
        'ps auxe',
        'ps -xwwE -o pid=,args=',
        'ps axo pid,etime',
        'cat /proc/1/environ',
        'docker exec web env',
        'docker inspect web',
        'docker inspect --format \'{{.State.Status}}\' web',
        'printenv HOME',
        'printenv JOURNAL_TOKEN',
        'env | grep TOKEN',
        'echo "$JOURNAL_TOKEN"',
    ];

    public function test_a_command_no_rule_covers_is_named_with_its_shape(): void
    {
        $line = $this->app->make(ShellLineReader::class)->read('ls src && frobnicate --all');

        $unknown = $this->app->make(UnknownCommandReader::class)->commandsIn($line);

        $this->assertSame(['frobnicate --all'], array_values($unknown));
    }

    #[TestWith([0])]
    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function test_the_kept_verdicts_are_those_the_kept_commands_get(int $batch): void
    {
        $sources = self::keptCommands();
        $size = (int) ceil(count($sources) / self::BATCH_COUNT);
        $agentActorId = $this->terminalAgent()->actorId();
        $batchSources = array_slice($sources, $batch * $size, $size, true);
        $verdicts = array_map($this->verdictOn(?, $agentActorId), $batchSources);

        if (getenv(self::WRITES) !== false) {
            self::keep($verdicts, $sources);
        }

        $kept = File::json(base_path(self::FILE), JSON_THROW_ON_ERROR);

        $this->assertSame(array_keys($sources), array_keys($kept));

        $this->assertSame(
            array_intersect_key($kept, $verdicts),
            $verdicts,
            'Run this test with '.self::WRITES.'=1 and test Rust again.',
        );
    }

    /**
     * The commands that are kept, by their id.
     *
     * @return array<string, string>
     */
    private static function keptCommands(): array
    {
        $cases = array_map(
            static fn (string $case): array => json_decode($case, true, flags: JSON_THROW_ON_ERROR),
            file(base_path(self::COMMANDS), FILE_IGNORE_NEW_LINES),
        );

        return [...array_column($cases, 'source', 'id'), ...array_combine(self::LINES, self::LINES)];
    }

    /**
     * Writes these verdicts beside those that were kept, in the order of the commands.
     *
     * @param  array<string, string>  $verdicts
     * @param  array<string, string>  $sources
     */
    private static function keep(array $verdicts, array $sources): void
    {
        $known = [...File::json(base_path(self::FILE), JSON_THROW_ON_ERROR), ...$verdicts];
        $ordered = array_intersect_key([...$sources, ...$known], $sources);

        File::put(base_path(self::FILE), json_encode($ordered, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n");
    }

    /**
     * What PHP says about the command: why it is refused, or whether it only reads.
     */
    private function verdictOn(string $command, string $agentActorId): string
    {
        $line = $this->app->make(ShellLineReader::class)->read($command);

        $refusal = ShellLineRefusal::reasonFor($line)
            ->orElse($this->app->make(EnvironmentGuard::class)->refusalOf($line))
            ->orElse($this->app->make(ProcessGuard::class)->refusalOf($agentActorId, $line));

        foreach ($refusal as $text) {
            return array_flip(self::faultTexts())[$text];
        }

        return $line->isReadOnly ? 'reads' : 'runs';
    }

    /**
     * What an agent reads for each fault, by its name in the program in Rust.
     *
     * @return array<string, string>
     */
    private static function faultTexts(): array
    {
        return [
            'waits' => __('agents.prompts.no_waiting'),
            'belongs_in_process' => __('agents.prompts.start_as_process'),
            'ends_programs' => __('agents.prompts.ends_programs_by_name'),
            'reads_environment' => __('agents.prompts.prints_environment'),
        ];
    }
}
