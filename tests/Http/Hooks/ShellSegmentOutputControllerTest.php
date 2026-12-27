<?php

declare(strict_types=1);

namespace Tests\Http\Hooks;

use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Http\Controllers\Hooks\ShellSegmentOutputController;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShellSegmentOutputController::class)]
final class ShellSegmentOutputControllerTest extends EngineTestCase
{
    public function test_the_output_of_a_segment_is_kept_with_its_own_token_and_refused_with_another(): void
    {
        $this->withExceptionHandling();

        $reports = Mockery::mock(TerminalProcessReports::class);
        $reports->expects('keepOutput')->with('process_1', 'printed')->once();

        $this->app->instance(TerminalProcessReports::class, $reports);

        $actorId = $this->actor()->actorId();
        $address = route('shell-segments.output', 'process_1');

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');

        $this->send($address, 'another-token', 'not mine')->assertUnauthorized();
        $this->send($address, 'process-token', 'printed')->assertNoContent();
    }

    /**
     * Sends the output as the program on the machine does.
     */
    private function send(string $address, string $token, string $output): TestResponse
    {
        return $this->call('POST', $address, server: ['HTTP_AUTHORIZATION' => "Bearer {$token}"], content: $output);
    }
}
