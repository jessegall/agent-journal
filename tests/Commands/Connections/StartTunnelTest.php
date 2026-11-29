<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Exceptions\CallbackIngressRefused;
use App\Connections\Integrations\Commands\StartTunnel\StartTunnelCommand;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareGatewayOperation;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use App\Sharing\Enums\GatewayOperationType;
use Tests\Commands\Sharing\SharingTestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Sharing\FakeShareGateway;

/**
 * The owner starts the tunnel: its gateway is asked to open once, and a tunnel with no gateway is refused.
 */
#[TestsCommand(StartTunnelCommand::class)]
final class StartTunnelTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private ShareGatewayConfiguration $configuration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
    }

    public function test_start_asks_the_gateway_to_open_once(): void
    {
        $this->setTunnel($this->configuration->id);

        $this->journal->asOwner(new StartTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE)));
        $this->journal->asOwner(new StartTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE)));

        $this->assertSame([GatewayOperationType::Open], $this->operations());
    }

    public function test_a_tunnel_with_no_gateway_has_nothing_to_start(): void
    {
        $this->setTunnel('');

        $this->journal->assertRefused(CallbackIngressRefused::class, fn () => $this->journal->asOwner(new StartTunnelCommand($this->journal->settingsRevision(SettingRegistry::CORE))));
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
}
