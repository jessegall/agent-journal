<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;
use App\Sharing\Models\ShareGatewayConfiguration;
use Domain\Documents\DocumentsDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Sharing\FakeShareGateway;

/**
 * The owner makes a share gateway configuration the default.
 */
#[TestsRoute('POST', 'sharing.make-share-gateway-default')]
final class MakeShareGatewayDefaultControllerMakeShareGatewayDefaultPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());

        return RouteCall::as(Caller::User)
            ->parameters(['configuration' => $configuration->id])
            ->headers(['Idempotency-Key' => 'gateway-1'])
            ->reply(MakeShareGatewayDefaultCommand::class, null)
            ->expects(MakeShareGatewayDefaultCommand::class, [
                'configurationId' => $configuration->id,
                'requestKey' => 'gateway-1',
            ]);
    }
}
