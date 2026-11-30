<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Web\Creation\WindowFactory;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Controllers\DocumentsController;
use Domain\Documents\Http\Windows\DocumentsWindow;
use Domain\Documents\Http\Windows\DocumentsWindowBuilder;
use Domain\Documents\Tests\Fixtures\DocumentFixtures;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the library of documents and reports.
 */
#[TestsRoute('GET', 'documents.library')]
final class LibraryGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_pane_builds_compact_rows_and_a_full_link(): void
    {
        $this->journal->owner();
        $factory = new WindowFactory($this->app);
        $factory->register(DocumentsWindow::class, DocumentsWindowBuilder::class);

        $pane = $factory->create(DocumentsWindow::class, Request::create('/?type=report'))->props;

        $this->assertSame([], $pane->items);
        $this->assertSame('/documents?type=report', $pane->fullUrl);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    public function test_the_page_sends_the_documents_its_filters_find_and_no_reports_for_documents_alone(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(DocumentFixtures::class)->publishedDocument('Design', 'Owner', 'The text');

        $this->actingAs($journal->ownerUser())->get(route('documents.library', ['type' => 'doc']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(DocumentsController::PAGE)
                ->where('type', 'doc')
                ->has('documents.rows', 1)
                ->where('reports', null)
                ->etc(),
        );
    }

    public function test_a_bad_cursor_is_refused(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('documents.library', ['type' => 'report', 'after' => 'invalid']))
            ->assertSessionHasErrors('after');
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
