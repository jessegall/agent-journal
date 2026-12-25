<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\AgentContainer;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\ExpectedMemoryReader;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\Tests;

#[Tests(ExpectedMemoryReader::class)]
final class ExpectedMemoryReaderTest extends AgentContainerTestCase
{
    /**
     * What a test run counts for that nobody knows anything of.
     */
    private const int UNKNOWN_MEGABYTES = 1536;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->workingAgent();
    }

    #[TestWith(['php artisan test', 'php artisan test --filter=one'])]
    #[TestWith(['vendor/bin/phpunit', 'vendor/bin/phpunit tests/OneTest.php'])]
    #[TestWith(['dotnet test', 'dotnet test --filter Name~One'])]
    #[TestWith(['npm test', 'npm test -- --grep one'])]
    #[TestWith(['./gradlew test', './gradlew test --tests One'])]
    #[TestWith(['mvn test', 'mvn -Dtest=One test'])]
    #[TestWith(['pytest', 'pytest -k one'])]
    #[TestWith(['go test ./...', 'go test ./... -run One'])]
    public function test_the_whole_suite_and_a_part_of_it_keep_numbers_of_their_own(string $whole, string $filtered): void
    {
        $this->ran($whole, 3000);
        $this->ran($filtered, 100);

        $this->assertSame(3600, $this->expectedOf($whole));
        $this->assertSame(120, $this->expectedOf($filtered));
        $this->assertSame(self::UNKNOWN_MEGABYTES, $this->expectedOf("{$filtered}Other"));
    }

    public function test_only_the_blanks_between_the_words_may_differ(): void
    {
        $this->ran('npm  test', 100);

        $this->assertSame(120, $this->expectedOf(' npm test '));
        $this->assertSame(self::UNKNOWN_MEGABYTES, $this->expectedOf("npm\ntest"));
    }

    public function test_it_counts_with_the_most_of_the_last_five_runs(): void
    {
        foreach ([900, 200, 500, 100, 100, 100] as $megabytes) {
            $this->ran('composer test:affected', $megabytes);
        }

        $this->assertSame(600, $this->expectedOf('composer test:affected'));
    }

    public function test_a_run_that_was_cut_short_never_makes_the_number_lower_and_one_that_held_more_makes_it_higher(): void
    {
        $this->ran('npm test', 500);

        foreach (range(1, 6) as $ignored) {
            $this->ran('npm test', 10, 137);
        }

        $this->assertSame(600, $this->expectedOf('npm test'));

        $this->ran('npm test', 1000, 137);
        $this->assertSame(1200, $this->expectedOf('npm test'));
    }

    public function test_a_command_that_only_ever_ran_out_of_memory_counts_for_at_least_what_it_held(): void
    {
        $this->ran('npm test', 100, 137);
        $this->assertSame(self::UNKNOWN_MEGABYTES, $this->expectedOf('npm test'));

        $this->ran('npm test', 4000, 137);
        $this->assertSame(4000, $this->expectedOf('npm test'));
    }

    public function test_a_run_that_was_not_measured_whole_counts_for_no_less_than_the_estimate(): void
    {
        $this->ran('docker build .', 50, isIncomplete: 'yes');

        $this->assertSame(self::UNKNOWN_MEGABYTES, $this->expectedOf('docker build .'));
    }

    public function test_the_number_of_the_agent_counts_until_the_command_ran_once(): void
    {
        $this->assertSame(4000, $this->expectedOf('npm run build', 4000));

        $this->ran('npm run build', 1000);

        $this->assertSame(1200, $this->expectedOf('npm run build', 4000));
    }

    /**
     * Runs the command to its end, with the most memory the program beside it saw it hold.
     */
    private function ran(string $command, int $megabytes, int $exitCode = 0, string $isIncomplete = 'no'): void
    {
        $process = $this->start($command);
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($process->actorId)->processesFolderIn($root);
        $kilobytes = $megabytes * 1024;

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$process->id}.memory", "{$kilobytes} {$isIncomplete}\n");

        $this->recordEnd($process, $exitCode);
    }

    /**
     * The megabytes a new run of the command counts for; that run is stopped and measured nothing.
     */
    private function expectedOf(string $command, int|null $given = null): int
    {
        $process = Process::query()->findOrFail($this->start($command, $given)->id);
        $reader = $this->app->make(ExpectedMemoryReader::class);
        $bytes = $reader->bytesFor($process->expectedBytes(), $process->repeat_key);

        $this->dispatch(new StopProcessCommand($process->id));

        return intdiv($bytes, 1024 ** 2);
    }

    private function start(string $command, int|null $given = null): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('tests', $command, ProcessType::Test, memoryMegabytes: $given);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }
}
