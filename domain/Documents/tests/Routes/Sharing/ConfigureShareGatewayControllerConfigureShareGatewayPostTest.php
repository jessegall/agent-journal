<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand;
use Domain\Documents\DocumentsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;

/**
 * The owner configures a share gateway.
 */
#[TestsRoute('POST', 'sharing.configure-share-gateway')]
final class ConfigureShareGatewayControllerConfigureShareGatewayPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $configuration = $journal->gatewayRevision(FakeShareGateway::settings());

        return RouteCall::as(Caller::User)
            ->headers(['Idempotency-Key' => 'gateway-1'])
            ->payload([
                'gatewayKey' => 'fake',
                'executableVersion' => '1.0.0',
                'providerHost' => 'gateway.example.test',
                'publicOrigin' => 'https://share.example.test',
                'listenerPort' => 8443,
                'secrets' => [],
                'makeDefault' => true,
            ])
            ->reply(ConfigureShareGatewayCommand::class, $configuration->to_configuration)
            ->expects(ConfigureShareGatewayCommand::class, [
                'gatewayKey' => 'fake',
                'executableVersion' => '1.0.0',
                'providerHost' => 'gateway.example.test',
                'publicOrigin' => 'https://share.example.test',
                'listenerPort' => 8443,
                'secretReferences' => [],
                'makesDefault' => true,
                'requestKey' => 'gateway-1',
            ]);
    }
}
