<?php

declare(strict_types=1);

namespace Tests\Commands\Sharing;

use App\Bus\Enums\CommandEntry;
use App\Sharing\Commands\ReopenSharedGateways\ReopenSharedGatewaysCommand;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Sharing\FakeShareGateway;
use Tests\Support\TestActorFactory;

/**
 * A new gateway run asks once for an open of every gateway that still has live shares and counts them; a gateway
 * already waiting to open is asked for nothing more.
 */
#[TestsCommand(ReopenSharedGatewaysCommand::class)]
final class ReopenSharedGatewaysTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'sharing supervisor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_gateway_with_live_shares_is_opened_once(): void
    {
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->grantForADay(TestActorFactory::record('binders.binder', 1), $configuration);
        $this->grantForADay(TestActorFactory::record('binders.binder', 2), $configuration);
        $this->assertSame(0, ShareGatewayOperation::query()->count());

        $first = $this->reopen();
        $second = $this->reopen();

        $this->assertSame([1, 0], [$first, $second]);

        $this->assertSame(1, ShareGatewayOperation::query()->where('type', GatewayOperationType::Open->value)->count());
    }

    private function reopen(): int
    {
        return $this->journal->runAtTrustedEntry(
            CommandEntry::ShareGateway,
            self::TRUSTED_ENTRY,
            new ReopenSharedGatewaysCommand((string) Str::ulid()),
        )->get();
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
