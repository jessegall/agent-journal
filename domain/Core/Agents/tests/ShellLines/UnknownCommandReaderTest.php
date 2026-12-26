<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Shell\Classifying\Contracts\CommandClassifier;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use Domain\Core\Agents\ShellLines\ReadOnlyLines;
use Domain\Core\Agents\ShellLines\UnknownCommandReader;
use Domain\Core\Agents\Support\ShellLineRefusal;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Keeps in one file what becomes of each kept command, which the program in Rust has to say the same
 * (rust/hooks/tests/shell_line.rs).
 */
#[Tests(UnknownCommandReader::class)]
final class UnknownCommandReaderTest extends EngineTestCase
{
    private const string COMMANDS = 'tests/Engine/Fixtures/ShellCorpus/cases.jsonl';

    private const string FILE = 'tests/Fixtures/ToolCards/lines.json';

    /**
     * Set to write the file anew, after a change of a rule about commands.
     */
    private const string WRITES = 'WRITE_TOOL_CARD_CASES';

    public function test_a_command_no_rule_covers_is_named_with_its_shape(): void
    {
        $line = $this->app->make(ShellLineReader::class)->read('ls src && frobnicate --all', ShellDialect::Bash);

        $unknown = $this->app->make(UnknownCommandReader::class)->commandsIn($line);

        $this->assertSame(['frobnicate --all'], array_values($unknown));
    }

    public function test_the_kept_verdicts_are_those_the_kept_commands_get(): void
    {
        $verdicts = [];

        foreach (file(base_path(self::COMMANDS), FILE_IGNORE_NEW_LINES) as $case) {
            $command = json_decode($case, true, flags: JSON_THROW_ON_ERROR);

            $verdicts[$command['id']] = $this->verdictOn($command['source']);
        }

        $written = json_encode($verdicts, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n";

        if (getenv(self::WRITES) !== false) {
            file_put_contents(base_path(self::FILE), $written);
        }

        $this->assertStringEqualsFile(
            base_path(self::FILE),
            $written,
            'Run this test with '.self::WRITES.'=1 and test Rust again.',
        );
    }

    /**
     * What becomes of the command in the shell of an agent: refused, unknown, or it runs, with the proof that it only reads.
     */
    private function verdictOn(string $command): string
    {
        $line = $this->app->make(ShellLineReader::class)->read($command, ShellDialect::Bash);
        $classification = $this->app->make(CommandClassifier::class)->classify($line);

        if (ShellLineRefusal::reasonFor($line, $classification)->isDefined()) {
            return 'refused';
        }

        if ($this->app->make(UnknownCommandReader::class)->commandsIn($line) !== []) {
            return 'unknown';
        }

        if ($this->app->make(ReadOnlyLines::class)->includes($line)) {
            return 'reads';
        }

        return 'runs';
    }
}
