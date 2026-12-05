<?php

declare(strict_types=1);

namespace Tests\Commands\Sharing;

use App\Bus\Contracts\CommandBus;
use App\Sharing\Commands\RecordShareAudit\RecordShareAuditCommand;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\ShareAudit;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * A sharing action records its change in the share audit under the actor who made it.
 */
#[TestsCommand(RecordShareAuditCommand::class)]
final class RecordShareAuditTest extends SharingTestCase
{
    use RefreshHookDatabase;

    public function test_the_change_is_recorded_under_the_dispatching_actor(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $this->journal->actAsUserId($owner->id);

        $this->app->make(CommandBus::class)->run(new RecordShareAuditCommand(ShareAuditType::GatewayChanged, 'default'));

        $audit = ShareAudit::query()->sole();
        $this->assertSame(ShareAuditType::GatewayChanged, $audit->type);
        $this->assertSame('default', $audit->reason_code);
        $this->assertSame($owner->id, $audit->actor_id);
        $this->assertNull($audit->share_id);
    }
}
