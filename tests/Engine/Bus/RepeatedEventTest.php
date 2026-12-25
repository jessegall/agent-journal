<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\BusOutbox;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * An event the outbox sends again after a crash, which some of its listeners got before, reaches all of them.
 */
#[EngineTest(BusOutbox::class)]
final class RepeatedEventTest extends EngineTestCase
{
    use RecordsNativeChildren;

    /**
     * The events that reached the last listener.
     *
     * @var list<BusMessage>
     */
    private array $received = [];

    /**
     * @param  string  $provider
     * @param  list<string>  $calls  the recorded hook calls of one turn
     */
    #[TestWith(['claude', ['prompt', 'shell command', 'tool finished', 'stop', 'session end']])]
    #[TestWith(['claude', ['subagent launch', 'subagent start', 'subagent launched', 'subagent tool call', 'subagent stop']])]
    #[TestWith(['claude', ['skill load', 'skill loaded', 'web search finished', 'stop']])]
    #[TestWith(['codex', ['prompt', 'shell command', 'tool finished', 'stop', 'session end']])]
    #[TestWith(['codex', ['subagent launch', 'subagent start', 'subagent launched', 'subagent stop']])]
    public function test_a_hook_call_that_is_sent_again_reaches_every_listener(string $provider, array $calls): void
    {
        $runId = $this->startRun($provider);

        foreach ($calls as $call) {
            $this->play($runId, $provider, $call);

            $this->assertReachesAllAgain(HookCalled::class);
        }
    }

    public function test_changed_files_that_are_sent_again_reach_every_listener(): void
    {
        $change = new FileChangeData('notes.md', FileChangeType::Update, 1, 0, []);
        $changes = RecordFileChangesData::new([$change]);

        $this->dispatch(new RecordFileChangesCommand($this->startRun('claude'), $changes));

        $this->assertReachesAllAgain(FileChangesRecorded::class);
    }

    /**
     * Starts a run of an agent about a chat, and listens to both events behind every listener of the journal.
     */
    private function startRun(string $provider): string
    {
        Queue::fake();

        $host = $this->hostOn($provider);
        $chat = $this->openInbox('Talk', [$this->actor(), $host]);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $host->actorId(),
            InboxSubject::of($chat->id),
            DriverRun::hashOf('token'),
            $this->driverOf($provider),
            workingFolder: new Some('/work'),
        ));

        Event::listen([HookCalled::class, FileChangesRecorded::class], function (BusMessage $event): void {
            $this->received[] = $event;
        });

        return $run->id;
    }

    /**
     * Sends the events that just came once more, and checks that each got past all listeners again.
     *
     * @param  class-string<BusMessage>  $type
     */
    private function assertReachesAllAgain(string $type): void
    {
        $sent = $this->received;
        $this->received = [];

        $this->assertContainsOnlyInstancesOf($type, $sent);
        $this->assertNotSame([], $sent);

        foreach ($sent as $event) {
            Event::dispatch($event);
        }

        $this->assertSame($sent, $this->received);

        $this->received = [];
    }
}
