<?php

declare(strict_types=1);

namespace Tests\Http\Hooks;

use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Controllers\Hooks\ShellSegmentOutputController;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShellSegmentOutputController::class)]
final class ShellSegmentOutputControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    public function test_the_output_of_a_segment_is_kept_with_its_own_token_and_refused_with_another(): void
    {
        $this->withExceptionHandling();

        $this->registerProcess();

        $this->send('another-token', 'not mine')->assertUnauthorized();
        $this->assertTrue($this->keptOutput()->isEmpty());

        $this->send('process-token', 'printed')->assertNoContent();
        $this->assertSame('printed', $this->keptOutput()->get());
    }

    public function test_new_output_goes_behind_what_came_before_and_is_refused_when_a_part_was_missed(): void
    {
        $this->withExceptionHandling();
        $this->registerProcess();

        $this->send('process-token', 'one ', ['HTTP_JOURNAL_OUTPUT_FROM' => '0'])->assertConflict();
        $this->send('process-token', "one \xe2\x9c", ['HTTP_JOURNAL_OUTPUT_SIZE' => '6'])->assertNoContent();
        $this->send('process-token', "\x93 two", ['HTTP_JOURNAL_OUTPUT_FROM' => '6'])->assertNoContent();
        $this->send('process-token', ' four', ['HTTP_JOURNAL_OUTPUT_FROM' => '20'])->assertConflict();

        $this->assertSame('one ✓ two', $this->keptOutput()->get(), 'A character that came in two parts is whole.');
    }

    public function test_a_report_that_says_the_process_waits_stops_its_clock_and_the_next_one_starts_it_again(): void
    {
        $this->actingOwner();

        $data = CreateBackgroundProcessData::new('tests elsewhere', 'make', isExternal: true);
        $id = $this->startInBackground($this->agentActor(), 'chat', $data);

        $this->app->make(ShellSegmentCache::class)->registerProcess($id, $id, 'make', 'process-token');

        $this->send('process-token', "queued\n\e]9;4;4\x07", process: $id)->assertNoContent();
        $this->assertTrue(Process::query()->findOrFail($id)->isWaiting());

        $this->send('process-token', "queued\n\e]9;4;4\x07\e]9;4;0\x07", process: $id)->assertNoContent();
        $this->assertFalse(Process::query()->findOrFail($id)->isWaiting());
    }

    /**
     * @return void
     */
    private function registerProcess(): void
    {
        $actorId = $this->actor()->actorId();

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');
    }

    /**
     * What is kept of the output.
     *
     * @return Option<string>
     */
    private function keptOutput(): Option
    {
        return $this->app->make(TerminalProcessReports::class)->outputOf('process_1');
    }

    /**
     * Sends the output as the program on the machine does.
     *
     * @param  string  $token
     * @param  string  $output
     * @param  array<string, string>  $headers
     * @param  string  $process
     * @return TestResponse
     */
    private function send(
        string $token,
        string $output,
        array $headers = [],
        string $process = 'process_1',
    ): TestResponse {
        return $this->call('POST', route('shell-segments.output', $process), server: [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            ...$headers,
        ], content: $output);
    }
}
