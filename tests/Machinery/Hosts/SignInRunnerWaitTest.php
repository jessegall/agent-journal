<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Console\Commands\RunSignInsCommand;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * The accounts service's sign-in runner waits for a journal it cannot reach, such as one still starting, instead of
 * ending, so its container stays up through a restart of the journal.
 */
#[TestsMachinery(RunSignInsCommand::class)]
final class SignInRunnerWaitTest extends TestCase
{
    public function test_the_runner_waits_while_the_journal_cannot_be_reached_and_goes_on_once_it_answers(): void
    {
        putenv('JOURNAL_URL=http://journal.test');
        putenv('JOURNAL_HOST_SECRET=runner-secret');
        Sleep::fake();
        Http::fake(['*' => Http::sequence()
            ->pushFailedConnection()
            ->whenEmpty(Http::response(null, Response::HTTP_NO_CONTENT))]);

        $this->artisan('accounts:run-sign-ins', ['--once' => true])->assertSuccessful();

        $reconciles = Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/end-overdue'));
        $this->assertCount(2, $reconciles);
        Sleep::assertSleptTimes(1);
    }

    protected function tearDown(): void
    {
        putenv('JOURNAL_URL');
        putenv('JOURNAL_HOST_SECRET');

        parent::tearDown();
    }
}
