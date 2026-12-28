<?php

declare(strict_types=1);

namespace Tests\Http\Hooks;

use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Options\Option;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Controllers\Hooks\ShellSegmentOutputController;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShellSegmentOutputController::class)]
final class ShellSegmentOutputControllerTest extends EngineTestCase
{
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
     * @return TestResponse
     */
    private function send(string $token, string $output, array $headers = []): TestResponse
    {
        $server = ['HTTP_AUTHORIZATION' => "Bearer {$token}", ...$headers];

        return $this->call('POST', route('shell-segments.output', 'process_1'), server: $server, content: $output);
    }
}
