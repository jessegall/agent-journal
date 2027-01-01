<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Http\Actions\PageActionAccess;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\SwitchesPages;

/**
 * An extension says who sees which page, and a page it hides is closed and gone from the menus and the search.
 */
#[TestSubject(NotesVisibility::class)]
final class NotesVisibilityTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MigratesFixtures;
    use SeedsInbox;
    use SwitchesPages;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());

        $this->actor();
    }

    public function test_a_hidden_page_and_what_stands_under_it_is_not_found_and_not_in_the_menu(): void
    {
        $chat = $this->openInbox('Lamps', $this->current()->actor());

        $this->writeNotes(NotesVisibility::FOCUS);

        $this->withExceptionHandling();

        $this->get(route('chats.index'))->assertNotFound();
        $this->get(route('chats.index')."/{$chat->id}")->assertNotFound();
        $this->get(route('skills.index'))->assertNotFound();
        $this->get(route('test-notes.index'))->assertOk();

        $navigation = $this->get(route('test-notes.index'))->inertiaProps('navigation');
        $keys = array_column($navigation['items'], 'key');

        $this->assertNotContains('chats.index', $keys);
        $this->assertNotContains('chats.index', array_column($navigation['places'], 'key'));
        $this->assertNotContains('skills.index', $keys);
        $this->assertContains('settings', $keys);
    }

    public function test_a_hidden_row_leaves_the_menu_and_its_page_is_closed(): void
    {
        $this->writeNotes(NotesVisibility::FOCUS, 'Buy milk');

        $rows = $this->get('/settings')->inertiaProps('navigationRows')['test-notes.titles'];

        $this->assertSame(['Buy milk'], array_column($rows, 'label'));
        $this->withExceptionHandling();

        $this->get(route('test-notes.index', ['title' => NotesVisibility::FOCUS]))->assertNotFound();
        $this->get(route('test-notes.index', ['title' => 'Buy milk']))->assertOk();
    }

    #[TestWith([21, true])]
    #[TestWith([20, false])]
    public function test_only_visible_rows_count_toward_the_menu_limit(int $count, bool $overflows): void
    {
        $titles = array_map(static fn (int $number): string => sprintf('Note %02d', $number), range(1, $count));

        $this->writeNotes(NotesVisibility::FOCUS, ...$titles);

        $rows = $this->get('/settings')->inertiaProps('navigationRows')['test-notes.titles'];
        $labels = array_column($rows, 'label');

        $this->assertSame(array_slice($titles, 0, 20), array_slice($labels, 0, 20));
        $this->assertCount($overflows ? 21 : 20, $rows);
    }

    public function test_a_page_out_of_the_menu_still_opens_by_its_address(): void
    {
        $keys = fn (): array => array_column($this->get('/settings')->inertiaProps('navigation')['items'], 'key');

        $this->assertContains('documents.index', $keys());

        $this->writeNotes(NotesVisibility::FOCUS);

        $this->assertNotContains('documents.index', $keys());

        $this->get(route('documents.index'))->assertOk();

        $link = PageActionData::visit('Documents', route('documents.index'));

        $this->assertTrue($this->app->make(PageActionAccess::class)->allows($link, $this->current()->actor()));
    }

    public function test_a_row_kept_out_of_the_menu_is_gone_for_an_owner_too_and_nothing_is_closed(): void
    {
        $keys = fn (): array => array_column($this->get('/settings')->inertiaProps('navigation')['items'], 'key');

        $this->writeNotes(NotesVisibility::FOCUS);

        $this->makeOwner($this->current()->actor());

        $this->app->forgetScopedInstances();

        $this->assertNotContains('documents.index', $keys());
        $this->assertContains('skills.index', $keys());

        $this->get(route('documents.index'))->assertOk();
    }

    public function test_search_and_menus_leave_a_hidden_page_out(): void
    {
        $this->openInbox('Lamps', $this->current()->actor());

        $found = fn (): array => $this->searchFor('Lamps');

        $this->assertNotSame([], $found());

        $this->writeNotes(NotesVisibility::FOCUS);

        $this->assertSame([], $found());

        $link = PageActionData::visit('Chats', route('chats.index'));

        $this->assertFalse($this->app->make(PageActionAccess::class)->allows($link, $this->current()->actor()));
    }

    public function test_an_owner_is_never_shut_out(): void
    {
        $this->writeNotes(NotesVisibility::FOCUS);

        $this->makeOwner($this->current()->actor());

        $this->app->forgetScopedInstances();

        $this->get(route('skills.index'))->assertOk();
    }

    public function test_the_menu_is_read_again_after_what_a_user_sees_changes_and_the_rule_reads_once(): void
    {
        $shown = $this->openWhole('/settings');
        $events = array_merge(...array_column($shown['liveProps']['navigation']['listeners'], 'events'));

        $this->assertContains('.TestNoteEvent', $events);

        $this->writeNotes('Buy milk', 'Call Ada', 'Feed the cat');

        $reads = array_filter(
            $this->queriesOn('test_extension_notes', fn () => $this->get('/settings')),
            static fn (string $query): bool => str_contains($query, 'exists'),
        );

        $this->assertCount(1, $reads);
    }

    /**
     * The records a search from a page finds.
     *
     * @param  string  $words
     * @return list<array<string, mixed>>
     */
    private function searchFor(string $words): array
    {
        $results = [];

        $keep = static function (Collection $found) use (&$results): bool {
            $results = $found->all();

            return true;
        };

        $this->get('/tasks?search='.$words)->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
            'searchResults',
            static fn (AssertableInertia $reload) => $reload->where('searchResults', $keep),
        ));

        return $results;
    }

    /**
     * Writes a note with each title through the form of its page.
     */
    private function writeNotes(string ...$titles): void
    {
        $address = ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class);

        foreach ($titles as $title) {
            $this->post($address, ['title' => $title])->assertSessionHasNoErrors();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
