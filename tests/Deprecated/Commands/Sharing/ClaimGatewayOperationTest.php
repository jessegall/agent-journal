<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Sharing\Commands\ClaimGatewayOperation\ClaimGatewayOperationCommand;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Support\ClaimedGatewayOperation;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use PhpOption\Option;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * A gateway run claims the next operation under a ninety second lease on a new endpoint version.
 */
#[TestsCommand(ClaimGatewayOperationCommand::class)]
final class ClaimGatewayOperationTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string HELD_OPERATION = 'A held operation is not claimed again.';

    private const string FIRST_RUN = '01JD8X0G9M3QZ6V4K2RUN0000A';

    private ShareGatewayConfiguration $configuration;

    private Share $share;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->share = $this->grantForADay(TestActorFactory::record('binders.binder', 1), $this->configuration);
        ShareGatewayOperation::create($this->configuration, GatewayOperationType::Open);
    }

    public function test_a_claim_takes_the_operation_under_a_ninety_second_lease_on_a_new_endpoint_version(): void
    {
        $claim = $this->claim(self::FIRST_RUN)->get();

        $this->assertSame(GatewayOperationType::Open, $claim->type);
        $this->assertSame(1, $claim->operation->endpointVersion);
        $this->assertSame(64, strlen($claim->operation->leaseToken));

        $this->assertEqualsWithDelta(
            CarbonImmutable::now()->addSeconds(90)->getTimestamp(),
            $claim->operation->leaseEndsAt,
            2,
        );

        $this->assertSame($this->configuration->id, $claim->operation->configurationId());
        $this->assertTrue($this->claim(self::FIRST_RUN)->isEmpty(), self::HELD_OPERATION);
    }

    /**
     * @return Option<ClaimedGatewayOperation>
     */
    private function claim(string $runId): Option
    {
        return $this->journal->asSystem(new ClaimGatewayOperationCommand($runId));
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
