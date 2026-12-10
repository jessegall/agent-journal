<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;
use App\Deprecated\Sharing\Exceptions\GatewayNotSetUp;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\Sharing\UnconfiguredShareGateway;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * The owner makes a saved gateway revision the default: its settings stay as saved, the previous default ends and the
 * change is audited once; a gateway that is not ready is refused and the previous default stays.
 */
#[TestsCommand(MakeShareGatewayDefaultCommand::class)]
final class MakeShareGatewayDefaultTest extends SharingTestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $gateways = $this->app->make(ShareGatewayRegistry::class);
        $gateways->register(FakeShareGateway::KEY, FakeShareGateway::class);
        $gateways->register(UnconfiguredShareGateway::KEY, UnconfiguredShareGateway::class);
        $this->journal->owner();
    }

    public function test_the_revision_becomes_the_only_default_and_the_change_is_audited(): void
    {
        $previous = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $selected = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->makeDefault($previous->id);

        $this->makeDefault($selected->id);

        $this->assertSame([false, true], [$previous->refresh()->is_default, $selected->refresh()->is_default]);
        $this->assertEquals(FakeShareGateway::settings(), $selected->settings);
    }

    public function test_making_the_default_again_changes_nothing(): void
    {
        $selected = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->makeDefault($selected->id);

        $this->makeDefault($selected->id);

        $this->assertTrue($selected->refresh()->is_default);
        $this->assertSame(1, ShareGatewayConfiguration::query()->where('is_default', true)->count());
    }

    public function test_a_gateway_that_is_not_ready_is_refused_and_the_previous_default_stays(): void
    {
        $previous = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->makeDefault($previous->id);
        $origin = FakeShareGateway::PUBLIC_ORIGIN;
        $unready = new GatewayConfigurationPin(UnconfiguredShareGateway::KEY, '1.0.0', 'fake.test', $origin, 8100, []);
        $selected = $this->journal->gatewayRevision($unready);

        $this->assertThrows(fn () => $this->makeDefault($selected->id), GatewayNotSetUp::class);

        $this->assertSame([true, false], [$previous->refresh()->is_default, $selected->refresh()->is_default]);
    }

    private function makeDefault(string $configurationId): void
    {
        $key = (string) Str::ulid();
        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->app->make(RequestKey::class)->set($key);
        $this->app->make(CommandBus::class)->run(new MakeShareGatewayDefaultCommand($configurationId, $key));
    }
}
