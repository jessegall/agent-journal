<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationRow;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NoteTitleReader;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\SwitchesPages;

/**
 * An extension puts rows of its own records in the side navigation, which every browser reads once and again only after a
 * change of those records.
 */
#[TestSubject(NoteTitleReader::class)]
final class NoteTitleReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MigratesFixtures;
    use SwitchesPages;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());

        $this->actor();
    }

    public function test_each_row_has_its_address_and_its_number_and_shows_only_to_whose_records_they_are(): void
    {
        $this->writeNotes('Buy milk', 'Buy milk', 'Call Ada');

        $this->assertSame([
            [
                'label' => 'Buy milk',
                'icon' => 'test-extension:note',
                'url' => route('test-notes.index', ['title' => 'Buy milk'], absolute: false),
                'count' => 2,
            ],
            [
                'label' => 'Call Ada',
                'icon' => 'test-extension:note',
                'url' => route('test-notes.index', ['title' => 'Call Ada'], absolute: false),
                'count' => 1,
            ],
        ], $this->rows());

        $this->actingAs($this->newActor());

        $this->assertSame([], $this->rows());
    }

    public function test_more_rows_than_show_end_in_one_that_leads_to_all_of_them(): void
    {
        $this->writeNotes(...array_map(static fn (int $number): string => "Note {$number}", range(1, 21)));

        $rows = $this->rows();

        $this->assertCount(NavigationRow::LIMIT + 1, $rows);
        $this->assertSame([
            'label' => __('core.navigation.all_rows'),
            'icon' => Icon::Continue->value,
            'url' => route('test-notes.index', absolute: false),
            'count' => null,
        ], $rows[NavigationRow::LIMIT]);
    }

    public function test_a_visit_reads_the_rows_once_and_again_only_after_a_change_of_the_records(): void
    {
        $this->writeNotes('Buy milk');

        $shown = $this->openWhole('/settings');
        $events = array_merge(...array_column($shown['liveProps']['navigationRows']['listeners'], 'events'));

        $this->assertSame(['.NoteEvent'], $events);

        $visit = fn (): mixed => $this->visitFrom($shown, route('tasks.index'))->assertJsonMissingPath(
            'props.navigationRows',
        );

        $this->assertSame([], $this->readsOfRows($visit));

        $this->writeNotes('Buy milk');

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
            'navigationRows',
            fn (AssertableInertia $reload) => $reload->where('navigationRows', [NoteTitleReader::KEY => [[
                'label' => 'Buy milk',
                'icon' => 'test-extension:note',
                'url' => route('test-notes.index', ['title' => 'Buy milk'], absolute: false),
                'count' => 2,
            ]]]),
        ));
    }

    public function test_an_action_on_the_page_brings_the_rows_it_changed(): void
    {
        $shown = $this->openWhole('/test-notes');
        $address = ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class);

        $this->press($shown, 'post', $address, ['title' => 'Buy milk'])
            ->assertJsonPath('props.navigationRows', fn (array $rows): bool => (
                $rows[NoteTitleReader::KEY][0]['label'] === 'Buy milk'
            ));
    }

    public function test_rows_an_extension_hides_are_read_on_no_page(): void
    {
        $this->app->instance(NotesNavigation::class, new class implements NavigationExtension
        {
            #[Override]
            public function arrange(Navigation $navigation): Navigation
            {
                return $navigation->hiding(NoteTitleReader::KEY);
            }
        });

        $visit = fn (): mixed => $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigationRows', [])
            ->etc());

        $this->assertSame([], $this->readsOfRows($visit));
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
     * The rows of the source as a page sends them.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        return $this->get('/settings')->inertiaProps('navigationRows')[NoteTitleReader::KEY];
    }

    /**
     * The queries of the work that read rows of the navigation, which count the notes by their title.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function readsOfRows(callable $work): array
    {
        $queries = $this->queriesOn('test_extension_notes', $work(...));

        return array_values(array_filter($queries, str_contains(?, 'group by')));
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
