<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\Icon;
use Domain\Chat\Listeners\MarkJournalAction;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;

#[Tests(MarkJournalAction::class)]
final class MarkJournalActionTest extends EngineTestCase
{
    public function test_what_an_actor_did_shows_as_a_mark_in_its_chat_with_its_details(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->app->make(Dispatcher::class)->dispatch($this->activityOf($actor->getKey()));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.0.text', 'Saved a memory')
            ->where('entries.0.icon', Icon::Bulb->value)
            ->where('entries.0.details.0.label', 'Memory')
            ->where('entries.0.details.0.value', 'Keep the tests fast'));
    }

    public function test_an_actor_working_in_no_chat_gets_no_mark(): void
    {
        $this->app->make(Dispatcher::class)->dispatch($this->activityOf($this->actor()->getKey()));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * An activity of the actor that saved a memory.
     */
    private function activityOf(string $actorId): ActorActivity
    {
        return new readonly class($actorId) implements ActorActivity
        {
            public function __construct(private string $actorId) {}

            public function actorId(): string
            {
                return $this->actorId;
            }

            public function activityLine(): string
            {
                return 'Saved a memory';
            }

            public function activityIcon(): Icon
            {
                return Icon::Bulb;
            }

            /**
             * @return array<string, string>
             */
            public function activityDetails(): array
            {
                return [
                    'Memory' => 'Keep the tests fast',
                ];
            }
        };
    }
}
