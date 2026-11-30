<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use Tests\Support\Connections\LeasesGitReads;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

/**
 * A private import's clone discovers its leased repository through the journal's relay, with its lease token.
 */
#[TestsRoute('GET', 'connections.transfers.git')]
final class TransfersGitGetTest extends RouteEntryTestCase
{
    use LeasesGitReads;

    protected function arrange(TestJournal $journal): RouteCall
    {
        [$lease, $headers] = $this->leaseGitReads($journal);

        return RouteCall::as(Caller::Public)
            ->parameters(['lease' => $lease, 'operation' => 'info/refs'])
            ->query(['service' => 'git-upload-pack'])
            ->headers($headers);
    }
}
