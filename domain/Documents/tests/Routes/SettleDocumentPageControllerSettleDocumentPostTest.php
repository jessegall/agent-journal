<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\SettleDocument\SettleDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner settles a document at its revision with a reason.
 */
#[TestsRoute('POST', 'documents.settle-document')]
final class SettleDocumentPageControllerSettleDocumentPostTest extends GuardedRouteEntryTestCase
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

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number])
            ->payload(['reason' => 'Built and checked.', 'revision' => 1])
            ->expects(SettleDocumentCommand::class, [
                'documentNumber' => $document->number,
                'expectedRevision' => 1,
                'reason' => 'Built and checked.',
            ]);
    }
}
