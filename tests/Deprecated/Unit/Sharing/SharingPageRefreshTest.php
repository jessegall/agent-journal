<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Http\Listeners\BroadcastPageChange;
use App\Deprecated\Providers\DomainEventServiceProvider;
use App\Deprecated\Sharing\Events\ShareActivated;
use App\Deprecated\Sharing\Events\ShareCreated;
use App\Deprecated\Sharing\Events\ShareExpired;
use App\Deprecated\Sharing\Events\ShareFailed;
use App\Deprecated\Sharing\Events\ShareGatewayChanged;
use App\Deprecated\Sharing\Events\ShareRequested;
use App\Deprecated\Sharing\Events\ShareRevoked;
use App\Deprecated\Sharing\Events\ShareScopeChanged;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * The owner-facing sharing events notify the owner's open pages to reread: each is mapped to the page-change broadcast,
 * a share activated in one place sends the owner's channel a page change carrying nothing, and an agent's proposal
 * alone does not.
 */
#[TimeLimit(seconds: 5, reason: 'Its commands commit for real, and it empties nine tables around each test.')]
final class SharingPageRefreshTest extends SharingTestCase
{
    private const string RUN = '01JD8X0G9M3QZ6V4K2RUN0000A';

    public function test_every_owner_facing_sharing_event_rereads_the_owners_pages(): void
    {
        $map = new DomainEventServiceProvider($this->app)->discoverEvents();

        foreach ([
            ShareCreated::class,
            ShareActivated::class,
            ShareFailed::class,
            ShareScopeChanged::class,
            ShareRevoked::class,
            ShareExpired::class,
            ShareGatewayChanged::class,
        ] as $event) {
            $this->assertContains(
                BroadcastPageChange::class.'@handle',
                $map[$event] ?? [],
                $event,
            );
        }

        $this->assertNotContains(BroadcastPageChange::class.'@handle', $map[ShareRequested::class] ?? []);
    }

    /**
     * A share the journal's owner granted on the root for a day, kept under the root's reference.
     */
    private function grantForADay(RecordIdentity $root, ShareGatewayConfiguration $configuration): Share
    {
        $name = $root->reference();

        return $this->journal->shareForADay(
            $name,
            $root,
            $configuration,
        )->shareCalled($name);
    }
}
