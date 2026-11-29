<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner saves the client of the application registered at a provider.
 */
#[TestsRoute('POST', 'connections.integrations.application')]
final class IntegrationsApplicationPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        config([
            'journal.files.places.integration-secrets' => sys_get_temp_dir().'/application-route-'.bin2hex(random_bytes(6)),
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->parameters(['application' => '01JQ3X5V7Z9B2D4F6H8K0M2N4Q'])
            ->payload(['clientId' => 'client-1', 'clientSecret' => 'client-secret'])
            ->expects(SaveIntegrationApplicationCommand::class, ['applicationId' => '01JQ3X5V7Z9B2D4F6H8K0M2N4Q', 'clientId' => 'client-1']);
    }
}
