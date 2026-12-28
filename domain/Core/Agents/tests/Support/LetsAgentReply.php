<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\DockerDriverLauncher;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use Closure;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\ContainerRecordedLauncher;
use Tests\Support\RecordedDriver;

/**
 * A chat of the user with an agent, whose turns run with a recorded driver.
 */
trait LetsAgentReply
{
    use PlaysRecordedReplies;
    use ResolvesMessages;
    use SeedsInbox;

    private Actor $user;

    private AgentResource $agent;

    private string $inboxId;

    /**
     * Starts the chat of a new user with a new agent.
     */
    private function startChat(): void
    {
        $this->user = $this->actor();

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->sharedAccountId(), $data));

        $this->inboxId = $this->openInbox('Talk', [$this->user, $this->agent])->id;
    }

    /**
     * Sends the message from the chat's page and runs the turn that follows from it.
     *
     * @param  string  $body
     * @param  Closure(string): RecordedDriver  $recordingOf  the driver's recording for the prompt it is shown
     * @param  Closure(): mixed  $work  what happens while the driver starts
     * @return void
     */
    private function letAgentReply(
        string $body,
        Closure $recordingOf,
        Closure $work = static function (): void {},
    ): void {
        $this->runWith($this->sendMessage($body), $recordingOf, $work);
    }

    /**
     * Sends the message of the user, and gives the reply it queued.
     */
    private function sendMessage(string $body): ReplyToMessage
    {
        $this->travel(1)->seconds();

        $queue = Queue::getFacadeRoot();

        Queue::fakeExcept([DeliverMessage::class]);

        $this->domain(InboxesApi::class)->send($this->inboxId, $body);

        Queue::assertPushed(ReplyToMessage::class, 1);

        $job = Queue::pushed(ReplyToMessage::class)->sole();

        Queue::swap($queue);

        return $job;
    }

    /**
     * Runs the reply with a driver that answers the messages that wait now.
     *
     * @param  ReplyToMessage  $job
     * @param  Closure(string): RecordedDriver  $recordingOf  the driver's recording for the prompt it is shown
     * @param  Closure(): mixed  $work  what happens while the driver starts
     * @return void
     */
    private function runWith(
        ReplyToMessage $job,
        Closure $recordingOf,
        Closure $work = static function (): void {},
    ): void {
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);
        $prompts = [];

        foreach ($this->domain(InboxesApi::class)->findMessages($filters) as $message) {
            $prompts[] = self::presented($this->inboxId, $message->id, $message->body);
        }

        $recording = $recordingOf(implode("\n\n", $prompts));
        $launcher = new ContainerRecordedLauncher($this->app->make(DockerDriverLauncher::class), $recording, $work);

        $this->app->instance(DriverLauncher::class, $launcher);

        $this->app->call([$job, 'handle']);
    }

    /**
     * What the agent wrote in the chat.
     *
     * @return list<string>
     */
    private function replies(): array
    {
        return $this->bodiesWrittenBy($this->inboxId, $this->agent->actorId());
    }
}
