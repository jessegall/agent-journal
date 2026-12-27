<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Shell\Contracts\ShellLineReader;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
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
        $verdicts = array_map($this->verdictOn(...), array_slice($sources, $batch * $size, $size, true));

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

        return array_column($cases, 'source', 'id');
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
     * What becomes of the command in the shell of an agent: refused, unknown, or it runs, with the proof that it only reads.
     */
    private function verdictOn(string $command): string
    {
        $line = $this->app->make(ShellLineReader::class)->read($command);

        if (ShellLineRefusal::reasonFor($line)->isDefined()) {
            return 'refused';
        }

        if ($this->app->make(UnknownCommandReader::class)->commandsIn($line) !== []) {
            return 'unknown';
        }

        if ($line->isReadOnly) {
            return 'reads';
        }

        return 'runs';
    }
}
