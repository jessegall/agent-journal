<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Text;

use Domain\Documents\DocumentsDomain;
use Domain\Documents\Tests\Fixtures\DocumentFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user reads the first lines of a document's published revision: nothing is sent on.
 */
#[TestsRoute('GET', 'text.read')]
final class ReadTextControllerReadGetTest extends GuardedRouteEntryTestCase
{
    private const string BODY = "# Plan\n\nFirst line.\nSecond line.\n";

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $document = $journal->fixtures(DocumentFixtureBuilder::class)
            ->publishedDocument('Design', 'Owner', self::BODY)
            ->documentCalled('Design');

        return RouteCall::as(Caller::User)->query([
            'target' => 'doc '.$document->number,
            'version' => '1',
            'first_line' => 1,
            'last_line' => 2,
        ]);
    }
}
