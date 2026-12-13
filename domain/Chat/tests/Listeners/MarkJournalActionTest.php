<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Chat\Listeners\MarkJournalAction;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Override;

#[Tests(MarkJournalAction::class)]
final class MarkJournalActionTest extends EngineTestCase
{
    public function test_what_an_actor_did_shows_as_a_mark_in_its_chat_with_its_details(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);

        $this->workInRun($actor, InboxSubject::of($chat->id));

        $this->app->make(Dispatcher::class)->dispatch($this->activityOf($actor->getKey()));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.text', 'Saved a memory')
            ->where('entries.items.0.icon', Icon::Bulb->value)
            ->where('entries.items.0.details.0.label', 'Memory')
            ->where('entries.items.0.details.0.value', 'Keep the tests fast'));
    }

    public function test_what_an_actor_did_shows_only_in_the_chat_it_works_in_now(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(CreateInboxData::from(['label' => 'First']), [$actor]);
        $second = $inboxes->create(CreateInboxData::from(['label' => 'Second']), [$actor]);

        $this->workInRun($actor, InboxSubject::of($second->id));
        $this->workInRun($actor, InboxSubject::of($first->id));

        $this->app->make(Dispatcher::class)->dispatch($this->activityOf($actor->getKey()));

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $first->id]);
        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $second->id]);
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

            #[Override]
            public function actorId(): string
            {
                return $this->actorId;
            }

            #[Override]
            public function activityLine(): string
            {
                return 'Saved a memory';
            }

            #[Override]
            public function activityIcon(): Icon
            {
                return Icon::Bulb;
            }

            /**
             * @return array<string, string>
             */
            #[Override]
            public function activityDetails(): array
            {
                return [
                    'Memory' => 'Keep the tests fast',
                ];
            }
        };
    }
}
