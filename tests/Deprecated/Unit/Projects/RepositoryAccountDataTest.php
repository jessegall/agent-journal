<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Deprecated\Projects\Data\RepositoryAccountData;
use Spatie\LaravelData\Optional;
use Tests\Deprecated\TestCase;

/**
 * A setup step shows the GitHub account with no page to manage it on, and keeps everything else the account holds.
 */
final class RepositoryAccountDataTest extends TestCase
{
    public function test_a_connected_account_loses_only_its_page(): void
    {
        $account = RepositoryAccountData::connectedAs('octo-owner', '/integrations', '/integrations/github/import');

        $shown = $account->withoutConnectPage();

        $this->assertInstanceOf(Optional::class, $shown->connectHref);
        $this->assertTrue($shown->isConnected);
        $this->assertSame('octo-owner', $shown->login);
        $this->assertSame('/integrations/github/import', $shown->importAddress);
    }

    public function test_a_connectable_account_keeps_its_ways_to_connect(): void
    {
        $account = RepositoryAccountData::connectable('/integrations', '/integrations/github/token', '/integrations/github/handover');

        $shown = $account->withoutConnectPage();

        $this->assertInstanceOf(Optional::class, $shown->connectHref);
        $this->assertSame('/integrations/github/token', $shown->tokenAddress);
        $this->assertSame('/integrations/github/handover', $shown->handoverAddress);
    }
}
