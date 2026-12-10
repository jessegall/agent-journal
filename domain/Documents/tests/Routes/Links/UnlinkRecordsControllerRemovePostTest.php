<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Links;

use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Support\Data\RecordIdentity;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Fixtures\DocumentFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner removes the link between two documents.
 */
#[TestsRoute('POST', 'links.remove')]
final class UnlinkRecordsControllerRemovePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $documents = $journal->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', 'Owner', 'The design.')
            ->publishedDocument('Spec', 'Owner', 'The spec.');

        $design = $documents->documentCalled('Design');
        $specification = $documents->documentCalled('Spec');

        $designIdentity = new RecordIdentity(Document::linkType(), $design->id);
        $specificationIdentity = new RecordIdentity(Document::linkType(), $specification->id);

        return RouteCall::as(Caller::User)
            ->payload(['source' => 'doc '.$design->number, 'target' => 'doc '.$specification->number])
            ->expects(UnlinkRecordsCommand::class, [
                'records' => new RecordPair($designIdentity, $specificationIdentity),
            ]);
    }
}
