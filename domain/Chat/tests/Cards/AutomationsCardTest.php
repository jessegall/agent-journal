<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Cards;

use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Models\Automation;
use Domain\Chat\Automation\SendMessage;
use Domain\Chat\Http\Cards\AutomationsCard;
use Domain\Chat\Tests\Support\AutomatesChats;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationsCard::class)]
final class AutomationsCardTest extends EngineTestCase
{
    use AutomatesChats;
    use OpensCards;
    use SeedsInbox;

    public function test_the_form_of_the_card_makes_changes_switches_and_deletes_an_automation(): void
    {
        $this->withExceptionHandling();

        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $empty = $this->automationsIn($chat->id);

        $this->assertSame([], $empty['items']);
        $this->assertTrue($empty['canChange']);
        $this->assertContains(SendMessage::KEY, array_column($empty['actions'], 'value'));

        $sent = [
            'title' => 'Release watch',
            'limit' => 'hourly',
            'place' => $empty['place'],
            'trigger' => [
                'type' => 'time',
                'localTime' => now('Europe/Amsterdam')->addDay()->format('Y-m-d\TH:i'),
                'timezone' => 'Europe/Amsterdam',
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'What is missing?'],
            ],
        ];

        $this->fromChat($chat->id)->post($empty['createHref'], $sent)->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('Release watch', $made['title']);
        $this->assertSame('hourly', $made['limit']);
        $this->assertSame('What is missing?', $made['text']);
        $this->assertSame($sent['trigger']['localTime'], $made['trigger']['localTime']);
        $this->assertTrue($made['isOn']);
        $this->assertSame(1, $this->badgeIn($chat->id, AutomationsCard::class)['count']);

        $this->fromChat($chat->id)
            ->post($made['updateHref'], [
                ...$sent,
                'title' => 'Morning check',
                'limit' => 'daily',
                'version' => $made['version'],
            ])
            ->assertSessionHasNoErrors();

        $changed = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('Morning check', $changed['title']);
        $this->assertSame('daily', $changed['limit']);

        $this->fromChat($chat->id)
            ->post($made['updateHref'], [...$sent, 'title' => 'Too late', 'version' => $made['version']])
            ->assertSessionHasErrors('form');

        $this->fromChat($chat->id)->post($changed['switch']['href'])->assertSessionHasNoErrors();

        $off = $this->automationsIn($chat->id)['items'][0];

        $this->assertFalse($off['isOn']);
        $this->assertSame('Morning check', $off['title']);

        $this->fromChat($chat->id)->post($off['delete']['href'])->assertRedirect(route('chats.show', $chat->id));

        $this->assertSame([], $this->automationsIn($chat->id)['items']);
    }

    public function test_the_card_makes_an_automation_that_waits_for_the_words_of_a_member(): void
    {
        $this->withExceptionHandling();

        $user = $this->actor();
        $chat = $this->inboxWith($user, $this->newActor());
        $card = $this->automationsIn($chat->id);

        $this->assertContains($user->actorId(), array_column($card['speakers'], 'value'));

        $sent = [
            'title' => 'Release watch',
            'place' => $card['place'],
            'trigger' => [
                'type' => 'said',
                'phrase' => 'blocked',
                'actorId' => $user->actorId(),
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'What is missing?'],
            ],
        ];

        $this->fromChat($chat->id)->post($card['createHref'], $sent)->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('said', $made['trigger']['type']);
        $this->assertSame('blocked', $made['trigger']['phrase']);
        $this->assertSame($user->actorId(), $made['trigger']['actorId']);
        $this->assertStringContainsString($user->name(), $made['trigger']['line']);
        $this->assertNull($made['nextAt']);

        $this->fromChat($chat->id)->post($made['switch']['href'])->assertSessionHasNoErrors();

        $off = $this->automationsIn($chat->id)['items'][0];

        $this->assertFalse($off['isOn']);
        $this->assertNotNull($off['switch']);
    }

    public function test_an_automation_that_ran_shows_its_run_and_has_to_get_another_time_to_run_again(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $this->saying('What is missing?', $chat->id);

        $this->runWhatIsDue();

        $shown = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame(AutomationStatus::Done->label(), $shown['status']);
        $this->assertNull($shown['switch']);
        $this->assertGreaterThan(0, $shown['historyVersion']);
        $history = $this->getJson(route('automations.history', $shown['id']))->assertSuccessful();
        $history->assertJsonCount(1, 'runs')->assertJsonPath('runs.0.hasFailed', false);
        $this->assertStringContainsString('message=', $history->json('runs.0.href'));
        $this->assertSame(0, $this->badgeIn($chat->id, AutomationsCard::class)['count']);
    }

    public function test_the_card_saves_and_shows_the_values_of_a_task_action(): void
    {
        $actor = $this->actor();
        $chat = $this->inboxWith($actor);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $card = $this->automationsIn($chat->id);
        $actions = array_column($card['actions'], null, 'value');

        $fields = array_column($actions['tasks.create']['fields'], 'name');
        $this->assertSame(['title', 'brief', 'holder', 'project'], $fields);
        $this->assertContains('tasks.completed', array_column($card['events'], 'value'));
        $this->assertContains('questions.answered', array_column($card['events'], 'value'));

        $input = [
            'title' => 'Check the release',
            'brief' => 'Record the result.',
            'holder' => $actor->actorId(),
            'project' => $project->id,
        ];
        $this->fromChat($chat->id)->post($card['createHref'], [
            'title' => 'Release watch',
            'place' => $card['place'],
            'trigger' => ['type' => 'event', 'key' => 'tasks.completed'],
            'action' => ['key' => 'tasks.create', 'input' => $input],
        ])->assertSessionHasNoErrors();

        $made = $this->automationsIn($chat->id)['items'][0];

        $this->assertSame('tasks.completed', $made['trigger']['eventKey']);
        $this->assertEquals($input, $made['actionInput']);
        $this->assertContains($project->name, $made['actionDetails']);
    }

    public function test_the_button_is_marked_while_one_failed_and_only_for_who_may_change_it(): void
    {
        $owner = $this->newActor();
        $maker = $this->actor();
        $chat = $this->inboxWith($owner, $maker);
        $automation = $this->saying('Hello', $chat->id);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $maker->actorId(), InboxAccess::Read));
        $this->runWhatIsDue();

        $this->assertSame(AutomationStatus::NeedsYou, Automation::query()->findOrFail($automation->id)->status);

        $forReader = $this->badgeIn($chat->id, AutomationsCard::class);

        $this->assertFalse($forReader['needsViewer']);
        $this->assertFalse($this->automationsIn($chat->id)['canChange']);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $maker->actorId(), InboxAccess::Full));

        $this->assertTrue($this->badgeIn($chat->id, AutomationsCard::class)['needsViewer']);
    }

    public function test_someone_removed_from_the_chat_cannot_read_its_automation_history(): void
    {
        $viewer = $this->actor();
        $chat = $this->inboxWith($viewer, $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $viewer->actorId()));

        $this->withExceptionHandling()->getJson(route('automations.history', $automation->id))->assertNotFound();
    }

    public function test_who_may_only_read_a_chat_without_automations_has_no_button_and_cannot_make_one(): void
    {
        $reader = $this->actor();
        $chat = $this->inboxWith($this->newActor(), $reader);

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read));

        $this->assertTrue($this->badgeIn($chat->id, AutomationsCard::class)['isHidden']);

        $address = $this->automationsIn($chat->id)['createHref'];

        $this->withExceptionHandling()->fromChat($chat->id)->post($address, [
            'title' => 'Release watch',
            'place' => RecordReference::to(Inbox::class, $chat->id)->toText(),
            'trigger' => [
                'type' => 'time',
                'localTime' => now()->addDay()->format('Y-m-d\TH:i'),
                'timezone' => 'UTC',
            ],
            'action' => [
                'key' => SendMessage::KEY,
                'input' => ['text' => 'Hello'],
            ],
        ])->assertNotFound();

        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * What the open card shows.
     *
     * @return array<string, mixed>
     */
    private function automationsIn(string $chatId): array
    {
        return $this->cardIn($chatId, AutomationsCard::class)['automations'];
    }

    /**
     * A request sent from the page of the chat.
     */
    private function fromChat(string $chatId): static
    {
        return $this->from(route('chats.show', $chatId));
    }
}
