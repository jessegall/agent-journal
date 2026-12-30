<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\ResumeUnfinishedSetup;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ResumeUnfinishedSetup::class)]
final class ResumeUnfinishedSetupTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_a_setup_that_stopped_halfway_opens_where_it_stopped(): void
    {
        $this->actor();

        $this->get(route('setup.security'));

        $this->get(route('home'))->assertRedirect(route('setup.security'));
    }

    public function test_a_setup_that_reached_its_last_page_lets_the_journal_open(): void
    {
        $this->actor();

        $this->get(route('setup.security'));
        $this->get(route('setup.done'));

        $response = $this->get(route('home'));

        $this->assertNotSame(route('setup.security'), $response->headers->get('Location'));
    }

    public function test_a_user_who_never_started_a_setup_opens_the_journal(): void
    {
        $this->actor();

        $response = $this->get(route('home'));

        $this->assertNotSame(route('setup.security'), $response->headers->get('Location'));
    }

    public function test_the_setup_of_an_extension_never_holds_a_user(): void
    {
        $this->actingOwner();

        $this->get(route('test-notes.setup.writing'));

        $response = $this->get(route('home'));

        $this->assertNotSame(route('test-notes.setup.writing'), $response->headers->get('Location'));
    }

    public function test_a_setup_page_itself_is_never_sent_elsewhere(): void
    {
        $this->actor();

        $this->get(route('setup.security'));

        $this->get(route('setup.security'))->assertOk();
    }

    public function test_a_picture_on_a_setup_page_is_never_sent_elsewhere(): void
    {
        $this->actor();

        $this->get(route('setup.security'));

        $response = $this->get(route('home'), ['Accept' => 'image/avif,image/webp,*/*;q=0.8']);

        $this->assertNotSame(route('setup.security'), $response->headers->get('Location'));
    }

    public function test_a_visit_asks_once_for_the_setups_and_a_reload_of_some_values_never(): void
    {
        $this->actor();

        DB::enableQueryLog();

        $this->get(route('tasks.index'))->assertOk();

        $this->assertCount(1, $this->questionsOnSetups());

        DB::flushQueryLog();

        $this->withHeader('X-Inertia-Partial-Data', 'items')->get(route('tasks.index'));

        $this->assertCount(0, $this->questionsOnSetups());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }

    /**
     * The queries sent about setups.
     *
     * @return array<int, string>
     */
    private function questionsOnSetups(): array
    {
        return preg_grep('/from "setup_runs"/', array_column(DB::getQueryLog(), 'query'));
    }
}
