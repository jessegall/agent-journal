<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Sharing\Commands\MoveGatewayDefault\MoveGatewayDefaultCommand;
use App\Deprecated\Sharing\Exceptions\GatewayNotSetUp;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\Sharing\UnconfiguredShareGateway;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * The default moves to a set-up revision and leaves every other one; a revision that is not set up is refused.
 */
#[TestsCommand(MoveGatewayDefaultCommand::class)]
final class MoveGatewayDefaultTest extends SharingTestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $gateways = $this->app->make(ShareGatewayRegistry::class);
        $gateways->register(FakeShareGateway::KEY, FakeShareGateway::class);
        $gateways->register(UnconfiguredShareGateway::KEY, UnconfiguredShareGateway::class);
    }

    public function test_the_default_moves_from_the_previous_revision(): void
    {
        $previous = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $selected = $this->journal->gatewayRevision(FakeShareGateway::settings());

        $this->journal->owner()->asSystem(new MoveGatewayDefaultCommand($previous->id));
        $this->journal->asSystem(new MoveGatewayDefaultCommand($selected->id));

        $this->assertSame([false, true], [$previous->refresh()->is_default, $selected->refresh()->is_default]);
    }

    public function test_a_revision_that_is_not_set_up_is_refused(): void
    {
        $origin = FakeShareGateway::PUBLIC_ORIGIN;
        $unready = new GatewayConfigurationPin(UnconfiguredShareGateway::KEY, '1.0.0', 'fake.test', $origin, 8100, []);
        $selected = $this->journal->gatewayRevision($unready);

        $this->assertThrows(
            fn () => $this->journal->owner()->asSystem(new MoveGatewayDefaultCommand($selected->id)),
            GatewayNotSetUp::class,
        );

        $this->assertFalse($selected->refresh()->is_default);
    }
}
