<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;
use Domain\Documents\DocumentsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;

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
        $configuration = $journal->gatewayRevision(FakeShareGateway::settings());

        return RouteCall::as(Caller::User)
            ->parameters(['configuration' => $configuration->id])
            ->headers(['Idempotency-Key' => 'gateway-1'])
            ->expects(MakeShareGatewayDefaultCommand::class, [
                'configurationId' => $configuration->id,
                'requestKey' => 'gateway-1',
            ]);
    }
}
