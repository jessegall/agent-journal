<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\RecoverDocument\RecoverDocumentCommand;
use Domain\Documents\Data\CloseResult;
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
 * The owner recovers the draft of a document with a reason.
 */
#[TestsRoute('POST', 'documents.recover-draft')]
final class RecoverDocumentPageControllerRecoverDraftPostTest extends GuardedRouteEntryTestCase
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
            ->payload(['token' => $opened->token, 'version' => $opened->version, 'reason' => 'The session ended.'])
            ->reply(RecoverDocumentCommand::class, new CloseResult(2, true))
            ->expects(RecoverDocumentCommand::class, [
                'draft' => new DraftTarget((string) $document->number, $opened->token, $opened->version),
                'reason' => 'The session ended.',
            ]);
    }
}
