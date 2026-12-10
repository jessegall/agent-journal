<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Http\Responses\PrivateResponseHeaderSet;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

#[TestsRoute('GET', 'documents.report-panel')]
final class ReportPanelControllerReportPanelGetTest extends RouteEntryTestCase
{
    public function test_the_panel_responds_with_the_published_record_and_is_never_cached(): void
    {
        $call = $this->arrangedCall();

        $this->send($call, Caller::User)->assertOk()
            ->assertJsonPath('title', 'Published')
            ->assertHeader('Cache-Control', PrivateResponseHeaderSet::NOT_STORED);
    }

    public function test_a_record_the_viewer_cannot_read_is_refused(): void
    {
        $call = $this->arrangedCall();

        $this->send($call->parameters(['recordKey' => '999999']), Caller::User)->assertNotFound();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $record = $journal->owner()->asOwner(new CreateReportCommand(
            title: 'Published',
            abstract: 'Description',
            body: '# Body',
            projectId: TestProjectFactory::local()->id,
        ))->get();

        return RouteCall::as(Caller::User)->parameters(['recordKey' => $record->number]);
    }
}
