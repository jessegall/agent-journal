<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Http\Pages\InboxShowPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Mockery;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(InboxShowPage::class)]
final class InboxShowPageTest extends EngineTestCase
{
    /**
     * The greeting.
     */
    private const string GREETING = 'Hello team';

    public function test_the_inbox_shows_beside_the_list_with_its_messages(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$actor]);

        $inboxes->send($inbox->id, 'First');
        $inboxes->send($inbox->id, 'Second');

        $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $inbox->id)
            ->where('detail.component.owner', 'Core/Inboxes')
            ->where('detail.component.path', 'components/reader/InboxReader')
            ->where('reader.title', 'Team')
            ->where('reader.menu.groups', self::hasNoWriteItem(?))
            ->where('reader.menu.groups', self::endsInDelete(?))
            ->has('reader.sections', 0)
            ->where('members.title', 'Members')
            ->has('members.lines', 1)
            ->has('messages.items', 2)
            ->where('messages.items.0.text', 'Second')
            ->where('messages.items.0.note', str_starts_with(?, 'Tester')));

        $this->assertDatabaseCount('message_readers', 0);
    }

    public function test_a_member_nobody_can_name_any_more_shows_no_id(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);

        $this->get("/inboxes/{$inbox->id}")->assertInertia(function (AssertableInertia $page): void {
            $this->app->instance(ActorNameReader::class, Mockery::mock(ActorNameReader::class, ['namesOf' => []]));

            $page->reloadOnly('members', fn (AssertableInertia $reload) => $reload
                ->where('members.lines.0.text', __('inboxes.inbox_members.former_member'))
                ->etc())->etc();
        });
    }

    public function test_a_message_of_the_journal_shows_its_name_though_it_is_no_member(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor()]);

        $this->current()->actingAsJournal(static fn () => $inboxes->send($inbox->id, 'A release is out.'));

        $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('messages.items.0.note', str_starts_with(?, 'Journal')));
    }

    public function test_scrolling_down_reads_the_next_page_of_older_messages(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$actor]);

        foreach (range(1, 51) as $number) {
            $inboxes->send($inbox->id, "Message text {$number}");
        }

        $firstPage = $this->get("/inboxes/{$inbox->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('messages.items', 50)
            ->where('messages.items.0.text', 'Message text 51'));

        $nextPage = $this->get(
            "/inboxes/{$inbox->id}?messages_page=2",
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('messages.items', 1)
            ->where('messages.items.0.text', 'Message text 1'));

        $this->assertSame(2, $firstPage->viewData('page')['scrollProps']['messages']['nextPage']);
        $this->assertSame(1, $nextPage->viewData('page')['scrollProps']['messages']['previousPage']);
        $this->assertNull($nextPage->viewData('page')['scrollProps']['messages']['nextPage']);
        $this->assertContains('messages.items', $nextPage->viewData('page')['mergeProps']);
    }

    public function test_the_write_form_makes_the_message(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$actor]);
        $address = ReaderActionAddress::of(CreateMessageCommand::class, $inbox->id);

        $this->from(route('inboxes.show', $inbox->id))->post($address, ['body' => self::GREETING])->assertRedirect();

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => self::GREETING,
        ]);
    }

    public function test_the_rename_form_gives_the_inbox_the_name_it_sends(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$actor]);
        $forms = $this->get(route('inboxes.show', $inbox->id))->inertiaProps('reader.menu.forms');

        $rename = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                RenameInboxCommand::class,
            )->key,
        );

        $this->from(route('inboxes.show', $inbox->id))->post($rename['url'], ['label' => 'Crew'])->assertRedirect();

        $this->assertSame('Crew', $this->domain(InboxesApi::class)->findOrFailById($inbox->id)->label);
    }

    public function test_an_empty_message_is_refused_at_its_field(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$actor]);
        $address = ReaderActionAddress::of(CreateMessageCommand::class, $inbox->id);

        $this->withExceptionHandling();

        $this->from(route('inboxes.show', $inbox->id))->post($address, ['body' => ''])->assertSessionHasErrors('body');
    }

    public function test_an_unknown_inbox_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/inboxes/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * Whether no item of the menu opens a form to write a message, which the chat itself is for.
     *
     * @param  Collection<int, array<string, mixed>>  $groups
     * @return bool
     */
    private static function hasNoWriteItem(Collection $groups): bool
    {
        $menu = json_encode($groups->all(), JSON_THROW_ON_ERROR);

        return ! str_contains($menu, '"inboxes.write"');
    }

    /**
     * Whether the menu's last group holds the one action that cannot be undone.
     *
     * @param  Collection<int, array{items: list<array{dangerous: bool}>}>  $groups
     * @return bool
     */
    private static function endsInDelete(Collection $groups): bool
    {
        return $groups->last()['items'][0]['dangerous'];
    }
}
