<?php

declare(strict_types=1);

namespace Tests\Engine\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

/**
 * Records the events of an agent run after its listeners have handled them.
 */
trait RecordsRepeatedEvents
{
    use RecordsNativeChildren;

    /**
     * The events that reached the last listener.
     *
     * @var list<BusMessage>
     */
    private array $received = [];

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
