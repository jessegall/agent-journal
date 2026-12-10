<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Http\Middleware\Web\SelectProject;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Http\Requests\CreateRecordRequest;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner files a new document from the library.
 */
#[TestsRoute('POST', 'documents.create-document')]
final class CreateDocumentPageControllerCreateDocumentPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    public function test_the_new_document_opens_at_its_address(): void
    {
        $call = $this->arrange($this->journal);
        $this->journal->recordCommands()->recorderReplies($call->replies);

        $this->send($call, $call->caller)->assertRedirect(route('documents.document', ['document' => 7], false));
    }

    public function test_a_missing_subject_line_is_refused_by_the_name_the_form_shows(): void
    {
        $this->journal->owner();
        $expected = trans('validation.required', ['attribute' => new CreateRecordRequest()->attributes()['abstract']]);
        $this->journal->recordCommands();

        $this->journal->post('documents.create-document', payload: [
            'title' => 'Design',
            'abstract' => '',
            'body' => '# Design',
        ], headers: [SelectProject::HEADER => TestProjectFactory::local()->id])->assertSessionHasErrors(['abstract' => $expected]);

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->headers([SelectProject::HEADER => TestProjectFactory::local()->id])
            ->payload(['title' => 'Design', 'abstract' => 'The plan.', 'body' => '# Design'])
            ->reply(CreateDocumentCommand::class, new CreatedRecord(
                strtolower((string) Str::ulid()),
                7,
                'documents.document',
            ))
            ->expects(CreateDocumentCommand::class, [
                'title' => 'Design',
                'abstract' => 'The plan.',
                'body' => '# Design',
                'relatedRecords' => [],
            ]);
    }
}
