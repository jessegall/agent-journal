<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\StartTunnel\StartTunnelCommand;
use App\Connections\Integrations\Commands\StopTunnel\StopTunnelCommand;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareGatewayOperation;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use App\Sharing\Commands\ClaimGatewayOperation\ClaimGatewayOperationCommand;
use App\Sharing\Commands\RecordGatewayHealth\RecordGatewayHealthCommand;
use App\Sharing\Commands\RecordGatewayOutcome\RecordGatewayOutcomeCommand;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use Tests\Commands\Sharing\SharingTestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Sharing\FakeShareGateway;

/**
 * The owner stops the tunnel: a running gateway is asked to close, and one not running is left alone.
 */
#[TestsCommand(StopTunnelCommand::class)]
final class StopTunnelTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string RUN = 'run-1';

    private ShareGatewayConfiguration $configuration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
    }

    public function test_stop_asks_a_running_gateway_to_close(): void
    {
        $this->setTunnel($this->configuration->id);
        $this->openTheGateway();

        $this->journal->asOwner(new StopTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE)));

        $this->assertEqualsCanonicalizing([GatewayOperationType::Open, GatewayOperationType::Close], $this->operations());
    }

    public function test_a_gateway_not_running_is_left_alone(): void
    {
        $this->setTunnel($this->configuration->id);

        $this->journal->asOwner(new StopTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE)));

        $this->assertSame([], $this->operations());
    }

    private function setTunnel(string $gateway): void
    {
        $core = $this->app->make(CoreSettings::class);
        $this->journal
            ->setting(SettingRegistry::CORE, $core->tunnelAddress, FakeShareGateway::PUBLIC_ORIGIN)
            ->setting(SettingRegistry::CORE, $core->tunnelGateway, $gateway);
    }

    /**
     * @return list<GatewayOperationType>
     */
    private function operations(): array
    {
        return ShareGatewayOperation::query()->pluck('type')->all();
    }

    /**
     * The supervisor opens the gateway Start asked for and finds it healthy.
     */
    private function openTheGateway(): void
    {
        $this->journal->asOwner(new StartTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE)));
        $claim = $this->journal->asSystem(new ClaimGatewayOperationCommand(self::RUN));
        $this->journal->asSystem(new RecordGatewayOutcomeCommand(
            self::RUN,
            $claim->operation->operationId,
            $claim->operation->endpointVersion,
            $claim->operation->leaseToken,
            GatewayOutcome::Succeeded,
        ));
        $this->journal->asSystem(new RecordGatewayHealthCommand(self::RUN, $this->configuration->id, 1, true));
    }
}
