<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\WaitingRecordFilters;
use App\Http\Actions\ReaderActionAddress;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Support\WaitingNoteSource;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\ReadsWaitingRecords;

/**
 * The records of an extension wait for a user beside those of the journal, and a page of it counts them all.
 */
#[TestSubject(WaitingNoteSource::class)]
final class WaitingNoteSourceTest extends EngineTestCase
{
    use MigratesFixtures;
    use ReadsWaitingRecords;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_a_note_that_asks_something_waits_for_its_user_and_counts_on_the_page(): void
    {
        $user = $this->actor();
        $address = ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class);

        foreach (['Buy milk', 'Which milk?'] as $title) {
            $this->post($address, ['title' => $title])->assertSessionHasNoErrors();
        }

        $waiting = $this->waitingFor($user, Note::class);

        $this->assertSame(['Which milk?'], array_column($waiting, 'title'));

        $reader = $this->app->make(WaitingRecordReader::class);
        $filters = WaitingRecordFilters::for($user)->ofTypes(Note::class);

        $this->assertCount(1, $reader->findMany($filters->askedBy($user->actorId())));
        $this->assertSame([], $reader->findMany($filters->askedBy($this->newActor()->actorId())));

        $this->get('/test-notes')->assertInertia(fn (AssertableInertia $page) => $page->where('waitingCount', 1)->etc());

        $this->actingAs($this->newActor());

        $this->get('/test-notes')->assertInertia(fn (AssertableInertia $page) => $page->where('waitingCount', 0)->etc());
    }

    public function test_the_page_reads_the_number_again_after_the_events_of_every_domain(): void
    {
        $this->actor();

        $live = $this->get('/test-notes')->viewData('page')['liveProps']['waitingCount']['listeners'];
        $events = array_merge(...array_column($live, 'events'));

        $this->assertContains('.TestNoteEvent', $events);
        $this->assertContains('.QuestionEvent', $events);
        $this->assertContains('.PlanEvent', $events);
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
