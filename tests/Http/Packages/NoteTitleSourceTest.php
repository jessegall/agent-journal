<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationMark;
use App\Engine\Domains\NavigationRow;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\Http\NoteTitleSource;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use InvalidArgumentException;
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
#[TestSubject(NoteTitleSource::class)]
final class NoteTitleSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MigratesFixtures;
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

    public function test_each_row_has_its_address_and_its_number_and_shows_only_to_whose_records_they_are(): void
    {
        $this->writeNotes('Buy milk', 'Buy milk', 'Call Ada');

        $this->assertSame([
            [
                'label' => 'Buy milk',
                'icon' => 'test-extension:note',
                'url' => route('test-notes.index', ['title' => 'Buy milk'], absolute: false),
                'count' => 2,
                'rows' => [
                    $this->noteRow(1, 'Buy milk', $this->notesTitled('Buy milk')[0]),
                    $this->noteRow(2, 'Buy milk', $this->notesTitled('Buy milk')[1]),
                ],
                'mark' => null,
                'hint' => null,
            ],
            [
                'label' => 'Call Ada',
                'icon' => 'test-extension:note',
                'url' => route('test-notes.index', ['title' => 'Call Ada'], absolute: false),
                'count' => 1,
                'rows' => [],
                'mark' => null,
                'hint' => null,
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
            'rows' => [],
            'mark' => null,
            'hint' => null,
        ], $rows[NavigationRow::LIMIT]);
    }

    public function test_a_visit_reads_the_rows_once_and_again_only_after_a_change_of_the_records(): void
    {
        $this->writeNotes('Buy milk');

        $shown = $this->openWhole('/settings');
        $events = array_merge(...array_column($shown['liveProps']['navigationRows']['listeners'], 'events'));

        $this->assertSame(['.DomainSwitchEvent', '.TestNoteEvent'], $events);

        $visit = fn (): mixed => $this->visitFrom($shown, route('tasks.index'))->assertJsonMissingPath(
            'props.navigationRows',
        );

        $this->assertSame([], $this->readsOfRows($visit));

        $this->writeNotes('Buy milk');

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
            'navigationRows',
            fn (AssertableInertia $reload) => $reload->where(
                'navigationRows',
                static fn (Collection $rows): bool => $rows[NoteTitleSource::KEY][0]['count'] === 2,
            ),
        ));
    }

    public function test_an_action_on_the_page_brings_the_rows_it_changed(): void
    {
        $shown = $this->openWhole('/test-notes');
        $address = ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class);

        $this->press($shown, 'post', $address, ['title' => 'Buy milk'])
            ->assertJsonPath('props.navigationRows', fn (array $rows): bool => (
                $rows[NoteTitleSource::KEY][0]['label'] === 'Buy milk'
            ));
    }

    public function test_the_rows_under_a_row_have_no_limit_and_one_mark_says_what_it_means(): void
    {
        $this->writeNotes(...array_fill(0, 24, 'Where is Ada?'));

        $row = $this->rows()[0];

        $this->assertCount(24, $row['rows']);
        $this->assertSame(NavigationMark::Queued->value, $row['mark']);
        $this->assertSame(__('core.navigation.mark_queued'), $row['hint']);
    }

    public function test_the_rows_under_the_rows_are_read_with_one_query_for_all_of_them(): void
    {
        $this->writeNotes('Buy milk', 'Buy milk');

        $one = count($this->queriesOn('test_extension_notes', $this->rows(...)));

        $this->writeNotes('Call Ada', 'Call Ada', 'Feed the cat', 'Feed the cat');

        $this->assertCount($one, $this->queriesOn('test_extension_notes', $this->rows(...)));
    }

    public function test_rows_under_a_row_hold_no_rows_of_their_own(): void
    {
        $leaf = new NavigationRow('Leaf', Icon::Lines, 'test-notes.index');
        $branch = new NavigationRow('Branch', Icon::Lines, 'test-notes.index', rows: [$leaf]);

        $this->expectException(InvalidArgumentException::class);

        new NavigationRow('Tree', Icon::Lines, 'test-notes.index', rows: [$branch]);
    }

    public function test_rows_an_extension_hides_are_read_on_no_page(): void
    {
        $this->app->instance(NotesNavigation::class, new class implements NavigationExtension
        {
            #[Override]
            public function arrange(Navigation $navigation): Navigation
            {
                return $navigation->hiding(NoteTitleSource::KEY);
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
     * The ids of the notes with the title, the oldest first.
     *
     * @param  string  $title
     * @return list<string>
     */
    private function notesTitled(string $title): array
    {
        return Note::query()->where('title', $title)->oldest('id')->pluck('id')->all();
    }

    /**
     * The row of one note as a page sends it.
     *
     * @param  int  $number
     * @param  string  $title
     * @param  string  $id
     * @return array<string, mixed>
     */
    private function noteRow(int $number, string $title, string $id): array
    {
        return [
            'label' => __('test_extension.navigation.note', ['number' => $number]),
            'icon' => 'test-extension:note',
            'url' => route('test-notes.index', [
                'title' => $title,
                'note' => $id,
            ], absolute: false),
            'count' => null,
            'rows' => [],
            'mark' => null,
            'hint' => null,
        ];
    }

    /**
     * The rows of the source as a page sends them.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        return $this->get('/settings')->inertiaProps('navigationRows')[NoteTitleSource::KEY];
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
