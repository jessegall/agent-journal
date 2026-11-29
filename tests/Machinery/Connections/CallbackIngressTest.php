<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\CallbackIngressRefused;
use App\Connections\Integrations\CallbackIngress;
use App\Models\Connections\CallbackLease;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareGatewayOperation;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use App\Sharing\Commands\ClaimGatewayOperation\ClaimGatewayOperationCommand;
use App\Sharing\Commands\RecordGatewayHealth\RecordGatewayHealthCommand;
use App\Sharing\Commands\RecordGatewayOutcome\RecordGatewayOutcomeCommand;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use Carbon\CarbonImmutable;
use Tests\Commands\Sharing\SharingTestCase;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Sharing\FakeShareGateway;

/**
 * A Connect attempt holds the callback gateway open only while it needs it: a public
 * deployment opens nothing, the first attempt opens the gateway, two attempts share its endpoint, the last one to end
 * or expire closes it, and an endpoint serving another host refuses before any consent opens.
 */
#[TestsMachinery(CallbackIngress::class)]
final class CallbackIngressTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string RUN = '01JD8X0G9M3QZ6V4K2RUN0000A';

    use ArrangesConnectAttempts;

    private ShareGatewayConfiguration $configuration;

    private string $attempt1;

    private string $attempt2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
        $this->attempt1 = $this->connectAttempt('request-1')->id;
        $this->attempt2 = $this->connectAttempt('request-2')->id;
    }

    public function test_a_public_deployment_answers_its_fixed_origin_and_holds_nothing_open(): void
    {
        $address = $this->ingress(isPublic: true)->acquire($this->attempt1, CarbonImmutable::now());

        $this->assertSame('share.fake.test', $address->host());
        $this->assertSame(0, CallbackLease::query()->count());
        $this->assertSame(0, ShareGatewayOperation::query()->count());
    }

    public function test_the_first_attempt_asks_the_gateway_to_open_and_waits_for_it(): void
    {
        $this->assertThrows(fn () => $this->ingress()->acquire($this->attempt1, CarbonImmutable::now()), CallbackIngressRefused::class);

        $this->assertSame([GatewayOperationType::Open], ShareGatewayOperation::query()->pluck('type')->all());
    }

    public function test_two_attempts_share_one_endpoint_and_the_last_to_end_closes_it(): void
    {
        $now = CarbonImmutable::now();
        $this->openFor($this->attempt1);

        $this->ingress()->acquire($this->attempt1, $now);
        $this->ingress()->acquire($this->attempt2, $now);
        $this->ingress()->release($this->attempt1, $now);
        $this->assertSame(0, $this->closes());

        $this->ingress()->release($this->attempt2, $now);
        $this->assertSame(1, $this->closes());
    }

    public function test_an_expired_attempt_lets_the_gateway_close(): void
    {
        $now = CarbonImmutable::now();
        $this->openFor($this->attempt1);
        $this->ingress()->acquire($this->attempt1, $now);

        $this->ingress()->closeWithoutDemand($now->addMinutes(CallbackLease::MINUTES - 1));
        $this->assertSame(0, $this->closes());

        $this->ingress()->closeWithoutDemand($now->addMinutes(CallbackLease::MINUTES + 1));
        $this->assertSame(1, $this->closes());
    }

    public function test_an_endpoint_serving_another_host_refuses_before_consent(): void
    {
        $this->openFor($this->attempt1);

        $this->assertThrows(
            fn () => $this->ingress('https://callbacks.other.test')->acquire($this->attempt1, CarbonImmutable::now()),
            CallbackIngressRefused::class,
        );
    }

    /**
     * The ingress for a gateway deployment with the given callback origin; an empty gateway is a public deployment.
     */
    private function ingress(string $origin = FakeShareGateway::PUBLIC_ORIGIN, bool $isPublic = false): CallbackIngress
    {
        $core = $this->app->make(CoreSettings::class);
        $this->journal
            ->setting(SettingRegistry::CORE, $core->tunnelAddress, $origin)
            ->setting(SettingRegistry::CORE, $core->tunnelGateway, $isPublic ? '' : $this->configuration->id);

        return $this->app->make(CallbackIngress::class);
    }

    /**
     * The attempt asks for the gateway, which the supervisor then opens and finds healthy.
     */
    private function openFor(string $attemptId): void
    {
        $this->assertThrows(fn () => $this->ingress()->acquire($attemptId, CarbonImmutable::now()), CallbackIngressRefused::class);
        $claim = $this->journal->asSystem(new ClaimGatewayOperationCommand(self::RUN));
        $this->assertNotNull($claim);
        $this->journal->asSystem(new RecordGatewayOutcomeCommand(
            self::RUN,
            $claim->operation->operationId,
            $claim->operation->endpointVersion,
            $claim->operation->leaseToken,
            GatewayOutcome::Succeeded,
        ));
        $this->journal->asSystem(new RecordGatewayHealthCommand(self::RUN, $this->configuration->id, 1, true));
    }

    private function closes(): int
    {
        return ShareGatewayOperation::query()->where('type', GatewayOperationType::Close)->count();
    }
}
