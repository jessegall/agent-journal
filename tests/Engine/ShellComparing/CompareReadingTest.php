<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Shell\Comparing\LineReadingWriter;
use App\Engine\Shell\Comparing\ReadingCounter;
use App\Engine\Shell\Enums\ReadingCount;
use App\Engine\Shell\Jobs\CompareReading;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CompareReading::class)]
final class CompareReadingTest extends EngineTestCase
{
    private const string COMMAND = 'cat notes.md | sort --key=secret-value';

    public function test_a_command_both_read_the_same_is_only_counted(): void
    {
        $log = Log::spy();
        $this->programReads([]);

        $this->compare();

        $this->assertCounts(compared: 1, different: 0);
        $log->shouldNotHaveReceived('warning');
        Http::assertSent(static fn (Request $request): bool => $request->url() === 'http://hooks:54711/read'
            && $request['command'] === self::COMMAND
            && $request['fillsSecrets'] === true);
    }

    public function test_a_difference_is_logged_by_the_shape_of_the_command_without_its_values(): void
    {
        $log = Log::spy();
        $this->programReads(['isReadOnly' => false]);

        $this->compare();

        $this->assertCounts(compared: 1, different: 1);
        $log->shouldHaveReceived('warning')->once()->with(
            Mockery::type('string'),
            Mockery::on(static fn (array $context): bool => $context['differences'] === ['isReadOnly']
                && $context['hook'] === 'hook-1'
                && ! str_contains($context['shape'], 'secret-value')),
        );
    }

    /**
     * Compares the two readings of the command.
     */
    private function compare(): void
    {
        $this->app->call([new CompareReading('hook-1', self::COMMAND), 'handle']);
    }

    /**
     * Has the program answer with PHP's own reading, with these values in the place of its own.
     *
     * @param  array<string, mixed>  $values
     */
    private function programReads(array $values): void
    {
        $writer = $this->app->make(LineReadingWriter::class);
        $reading = $writer->readingOf($writer->questionOf(self::COMMAND, ShellDialect::Bash));

        Http::fake(['hooks:54711/read' => Http::response([...$reading->toArray(), ...$values])]);
    }

    private function assertCounts(int $compared, int $different): void
    {
        $counter = $this->app->make(ReadingCounter::class);

        $this->assertSame($compared, $counter->valueOf(ReadingCount::Compared));
        $this->assertSame($different, $counter->valueOf(ReadingCount::Different));
    }
}
