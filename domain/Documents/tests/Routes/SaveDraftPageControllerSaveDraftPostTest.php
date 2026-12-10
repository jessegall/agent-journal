<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\SaveDocumentDraft\SaveDocumentDraftCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\DraftTarget;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner saves the draft's details and body as one action.
 */
#[TestsRoute('POST', 'documents.save-draft')]
final class SaveDraftPageControllerSaveDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        $opened = $journal->run(new OpenDocumentCommand((string) $document->number))->get();

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number])
            ->payload([
                'token' => $opened->token,
                'version' => $opened->version,
                'title' => 'Design',
                'abstract' => 'The plan, revised.',
                'body' => "# Design\nNew text.",
            ])
            ->reply(SaveDocumentDraftCommand::class, $opened)
            ->expects(SaveDocumentDraftCommand::class, [
                'draft' => new DraftTarget((string) $document->number, $opened->token, $opened->version),
                'title' => 'Design',
                'abstract' => 'The plan, revised.',
                'body' => "# Design\nNew text.",
            ]);
    }
}
