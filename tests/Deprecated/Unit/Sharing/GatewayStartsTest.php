<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Sharing\Enums\GatewayAddressObservation;
use App\Deprecated\Sharing\Exceptions\GatewayOpenFailed;
use App\Deprecated\Sharing\Support\Gateways\GatewayChildren;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewayStarter;
use Illuminate\Process\Factory as Processes;
use Illuminate\Process\FakeInvokedProcess;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;

/**
 * The one start every gateway opens through: a confirmed address keeps the program for the run under its endpoint
 * reference, another address stops it and refuses, no address before it exits refuses without signalling the exited
 * program, and closing the reference ends the program it keeps.
 */
final class GatewayStartsTest extends SharingTestCase
{
    private const string NO_ADDRESS = 'no public address';

    private Processes $processes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->processes = $this->app->make(Processes::class);
        $this->processes->fake(['*' => $this->processes->describe()->output('starting')->iterations(2)]);
    }

    public function test_a_confirmed_address_keeps_the_program_and_closing_it_ends_it(): void
    {
        $child = $this->start();
        $styles = 0;

        $endpoint = $this->app->make(
            GatewayStarter::class,
        )->open('fake', $this->operation(), $child, function () use (&$styles): GatewayAddressObservation {
            if (++$styles < 2) {
                return GatewayAddressObservation::Waiting;
            }

            return GatewayAddressObservation::Confirmed;
        });

        $this->assertSame(
            ['run-1:3', FakeShareGateway::PUBLIC_ORIGIN],
            [$endpoint->processReference, $endpoint->publicOrigin],
        );

        $this->assertFalse($child->hasReceivedSignal(15));

        $this->app->make(GatewayChildren::class)->stop('run-1:3');

        $this->assertTrue($child->hasReceivedSignal(15));
    }

    public function test_another_address_stops_the_program_and_refuses(): void
    {
        $child = $this->start();

        $this->assertThrows(
            fn () => $this->app->make(GatewayStarter::class)->open(
                'fake',
                $this->operation(),
                $child,
                fn () => GatewayAddressObservation::Unexpected,
            ),
            GatewayOpenFailed::class,
            GatewayOpenFailed::unexpectedAddress('fake')->getMessage(),
        );

        $this->assertTrue($child->hasReceivedSignal(15));
    }

    public function test_no_address_before_the_program_exits_refuses_and_signals_nothing_that_exited(): void
    {
        $child = $this->start();

        $this->assertThrows(
            fn () => $this->app->make(GatewayStarter::class)->open(
                'fake',
                $this->operation(),
                $child,
                fn () => GatewayAddressObservation::Waiting,
            ),
            GatewayOpenFailed::class,
            self::NO_ADDRESS,
        );

        $this->assertFalse($child->hasReceivedSignal(15));
    }

    private function start(): FakeInvokedProcess
    {
        $child = $this->processes->newPendingProcess()->start(['fake-gateway']);
        $this->assertInstanceOf(FakeInvokedProcess::class, $child);

        return $child;
    }

    private function operation(): GatewayOperation
    {
        return new GatewayOperation(
            'operation-1',
            'run-1',
            3,
            str_repeat('a', 64),
            time() + 90,
            new GatewayConfiguration('configuration-1', 1, FakeShareGateway::settings()),
        );
    }
}
