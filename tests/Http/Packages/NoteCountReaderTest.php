<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Contracts\SignalledNavigationCountSource;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationCount;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Http\Actions\ReaderActionAddress;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\NoteCountReader;
use Domain\TestExtension\Http\NotesNavigation;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\SwitchesPages;

/**
 * An extension puts a number behind its page in the side navigation, read once for the whole menu and again only after
 * a change of its records.
 */
#[TestSubject(NoteCountReader::class)]
final class NoteCountReaderTest extends EngineTestCase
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

    public function test_the_number_waits_on_the_viewer_whose_records_it_counts_and_says_so_in_words(): void
    {
        $this->writeNotes('Where is Ada?', 'Who has the key?', 'Buy milk');

        $this->assertSame([
            'test-notes.index' => [
                'count' => 2,
                'waitsOnViewer' => true,
                'hint' => trans_choice('test_extension.navigation.waiting', 2),
            ],
        ], $this->counts());

        $this->actingAs($this->newActor());

        $this->assertSame([], $this->counts());
    }

    public function test_a_visit_reads_the_numbers_once_and_again_after_a_change_of_the_records(): void
    {
        $shown = $this->openWhole('/settings');
        $events = array_merge(...array_column($shown['liveProps']['navigationCounts']['listeners'], 'events'));

        $this->assertSame(['.DomainSwitchEvent', '.NoteEvent'], $events);

        $this->visitFrom($shown, route('tasks.index'))->assertJsonMissingPath('props.navigationCounts');

        $this->writeNotes('Where is Ada?');

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly(
            'navigationCounts',
            fn (AssertableInertia $reload) => $reload->has('navigationCounts', 1),
        ));
    }

    public function test_a_source_that_hands_on_the_signals_of_what_waits_is_counted_again_when_a_question_is_asked(): void
    {
        $waiting = $this->app->make(WaitingRecordReader::class);

        $this->app->instance(NoteCountReader::class, new class($waiting) implements SignalledNavigationCountSource
        {
            public function __construct(private readonly WaitingRecordReader $waiting) {}

            #[Override]
            public function routes(): array
            {
                return ['test-notes.index'];
            }

            #[Override]
            public function countsFor(Actor $viewer): array
            {
                return ['test-notes.index' => new NavigationCount(1)];
            }

            #[Override]
            public function reloadSignals(): array
            {
                return $this->waiting->reloadSignals();
            }
        });

        $shown = $this->openWhole('/settings');
        $events = array_merge(...array_column($shown['liveProps']['navigationCounts']['listeners'], 'events'));

        $this->assertContains('.QuestionEvent', $events);
    }

    public function test_the_number_behind_a_hidden_page_is_not_read(): void
    {
        $this->app->instance(NotesNavigation::class, new class implements NavigationExtension
        {
            #[Override]
            public function arrange(Navigation $navigation): Navigation
            {
                return $navigation->hiding('test-notes.index');
            }
        });

        $this->writeNotes('Where is Ada?');

        $this->assertSame([], $this->counts());
    }

    public function test_a_source_gives_numbers_only_for_the_pages_it_names_as_its_own(): void
    {
        $this->app->instance(NoteCountReader::class, new class implements NavigationCountSource
        {
            #[Override]
            public function routes(): array
            {
                return ['test-notes.index'];
            }

            #[Override]
            public function countsFor(Actor $viewer): array
            {
                return [
                    'chats.index' => new NavigationCount(9),
                    'test-notes.index' => new NavigationCount(0),
                ];
            }
        });

        $this->assertSame([], $this->counts());
    }

    public function test_the_numbers_take_one_query_however_many_records_there_are(): void
    {
        $this->writeNotes('Where is Ada?');

        $one = count($this->queriesOn('test_extension_notes', $this->counts(...)));

        $this->writeNotes('Who has the key?', 'Is it late?', 'What now?');

        $this->assertCount($one, $this->queriesOn('test_extension_notes', $this->counts(...)));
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
     * The numbers as a page sends them.
     *
     * @return array<string, array<string, mixed>>
     */
    private function counts(): array
    {
        return $this->get('/settings')->inertiaProps('navigationCounts');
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
