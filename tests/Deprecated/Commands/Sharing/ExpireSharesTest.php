<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Sharing\Commands\ExpireShares\ExpireSharesCommand;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\ShareExpiry;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * The sharing supervisor ends every share past its deadline as expired and counts them; a share still within its
 * deadline stays as it is.
 */
#[TestsCommand(ExpireSharesCommand::class)]
final class ExpireSharesTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'sharing supervisor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_share_past_its_deadline_expires_and_one_within_it_stays(): void
    {
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $due = $this->grantForADay(TestActorFactory::record('binders.binder', 1), $configuration);
        $this->travel(2)->days();
        $current = $this->grantForADay(TestActorFactory::record('binders.binder', 2), $configuration);

        $expiry = $this->journal->asSystem(new ExpireSharesCommand(),
            self::TRUSTED_ENTRY,
        )->get();

        $this->assertEquals(new ShareExpiry(1, false), $expiry);
        $this->assertSame(ShareStatus::Expired, $due->refresh()->status);
        $this->assertNotSame(ShareStatus::Expired, $current->refresh()->status);
    }

    /**
     * A share the journal's owner granted on the root for a day, kept under the root's reference.
     */
    private function grantForADay(RecordIdentity $root, ShareGatewayConfiguration $configuration): Share
    {
        $name = $root->reference();

        return $this->journal->shareForADay(
            $name,
            $root,
            $configuration,
        )->shareCalled($name);
    }
}
