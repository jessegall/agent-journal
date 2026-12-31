<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\HookReply;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\SessionStartHandler;
use Illuminate\Contracts\Events\Dispatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SessionStartHandler::class)]
final class SessionStartHandlerTest extends EngineTestCase
{
    /**
     * The starts that were announced, each as it was kept at that moment.
     *
     * @var list<PreparedStart>
     */
    private array $announced = [];

    #[DataProvider('starts')]
    public function test_an_allowed_start_is_announced_once_with_the_text_it_was_sent(
        string $source,
        bool $isAfterCompaction,
    ): void {
        $run = $this->runThatStarts();

        $reply = $this->replyTo($run, $source);

        $this->assertCount(1, $this->announced);
        $this->assertEquals($run->origin(), $this->announced[0]->origin);
        $this->assertSame($isAfterCompaction, $this->announced[0]->isAfterCompaction);
        $this->assertEquals($reply->text(), $this->announced[0]->hook);

        $kept = $this->domain(PreparedStartRegistry::class)->get($run->origin(), $this->announced[0]->hookId);

        $this->assertTrue($kept->isEmpty());
        $this->assertDatabaseCount('driver_run_hook_calls', 1);
    }

    /**
     * Each way a session starts, and whether it goes on after a compaction.
     *
     * @return array<string, array{string, bool}>
     */
    public static function starts(): array
    {
        return [
            'a new session' => ['startup', false],
            'one that goes on' => ['resume', false],
            'one after a compaction' => ['compact', true],
        ];
    }

    public function test_a_start_the_hook_script_sent_again_gets_its_first_reply_and_is_not_announced_again(): void
    {
        $run = $this->runThatStarts();
        $sending = new Some(HookRequest::of('one-key', 'the payload'));

        $first = $this->replyTo($run, 'startup', $sending);
        $again = $this->replyTo($run, 'startup', $sending);

        $this->assertSame($first->reply->toArray(), $again->reply->toArray());
        $this->assertCount(1, $this->announced);
    }

    /**
     * A run whose session is about to start, while each announced start is noted.
     */
    private function runThatStarts(): DriverRun
    {
        $this->app->make(Dispatcher::class)->listen(SessionReplyPrepared::class, $this->note(...));

        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('a-token'),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        return DriverRun::query()->findOrFail($run->id);
    }

    /**
     * Notes the announced start as it is kept now.
     */
    private function note(SessionReplyPrepared $prepared): void
    {
        $start = $this->domain(PreparedStartRegistry::class)->get($prepared->origin, $prepared->hookId);

        $this->announced = [...$this->announced, ...$start];
    }

    /**
     * Has the start of a recorded session answered.
     *
     * @param  DriverRun  $run
     * @param  string  $source  how Claude Code says the session started
     * @param  Option<HookRequest>  $sending
     * @return HookReply
     */
    private function replyTo(DriverRun $run, string $source, Option $sending = new None()): HookReply
    {
        $hooks = $this->domain(AccountProviderRegistry::class)->hooksFor('claude')->get();
        $path = base_path('tests/Recordings/Hooks/claude-hooks.json');
        $recording = json_decode((string) file_get_contents($path), true);
        $payload = [...$recording['payloads']['session start'], 'source' => $source];
        $call = $hooks->callOf($payload, $run->working_folder);

        return $this->domain(SessionStartHandler::class)->replyTo($hooks, $run->origin(), $call, $sending);
    }
}
