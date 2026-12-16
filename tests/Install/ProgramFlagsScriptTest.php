<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The flags typed after journal, run for real through the launcher into a mock program: every flag reaches the program
 * unchanged and in order, and the model and effort the launcher applies replace --model and --effort.
 */
final class ProgramFlagsScriptTest extends EngineTestCase
{
    /**
     * The value of --chrome the fixture types, with a space in it.
     */
    private const string CHROME_VALUE = 'a b';

    /**
     * The argument after -- the fixture types, with a space in it.
     */
    private const string RAW_VALUE = 'x y';

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_every_flag_but_model_and_effort_reaches_the_program_unchanged_and_in_order(): void
    {
        $arguments = $this->argumentsOf('claude', '--dangerously-skip-permissions');
        $applied = (int) array_search('--model', $arguments, true);

        $this->assertSame(
            [
                '--model',
                'sonnet',
                '--effort',
                'high',
                '--dangerously-skip-permissions',
                '--chrome',
                self::CHROME_VALUE,
                '--',
                '--raw',
                self::RAW_VALUE,
            ],
            array_slice($arguments, $applied),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function programs(): array
    {
        return [
            'claude' => [
                'claude',
                '--dangerously-skip-permissions',
            ],
            'codex' => [
                'codex',
                '--dangerously-bypass-approvals-and-sandbox',
            ],
        ];
    }

    #[DataProvider('programs')]
    public function test_the_switch_on_gives_the_program_its_flag_once(string $program, string $flag): void
    {
        $arguments = $this->argumentsOf($program, $flag);

        $this->assertSame(1, count(array_keys($arguments, $flag, true)));

        $this->assertSame([
            '--chrome',
            self::CHROME_VALUE,
            '--',
            '--raw',
            self::RAW_VALUE,
        ], array_slice($arguments, -5));
    }

    #[DataProvider('programs')]
    public function test_the_switch_off_leaves_out_the_flag_even_when_typed(string $program, string $flag): void
    {
        $arguments = $this->argumentsOf($program, '');

        $this->assertNotContains($flag, $arguments);
        $this->assertNotContains('--dangerously-skip-permissions', $arguments);

        $this->assertSame([
            '--chrome',
            self::CHROME_VALUE,
            '--',
            '--raw',
            self::RAW_VALUE,
        ], array_slice($arguments, -5));
    }

    /**
     * The arguments the program got, one each, when started with the start screen's flag to skip permission questions.
     *
     * @param  string  $program
     * @param  string  $skipFlag
     * @return list<string>
     */
    private function argumentsOf(string $program, string $skipFlag): array
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->run(dirname(__DIR__).'/Fixtures/TerminalMenu/program-flags.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'PROGRAM' => $program,
            'SKIP_FLAG' => $skipFlag,
        ]);

        return explode("\n", trim((string) file_get_contents("{$this->docker->home}/args"), "\n"));
    }
}
