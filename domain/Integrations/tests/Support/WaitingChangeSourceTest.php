<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\WaitingChangeSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingChangeSource::class)]
final class WaitingChangeSourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsChanges;

    public function test_a_change_waits_for_the_user_whose_account_makes_it_until_it_expires(): void
    {
        $change = $this->preparedChange();
        [$waiting] = $this->waitingFor($this->owner, IntegrationChange::class);

        $this->assertSame($change->title, $waiting->title);
        $this->assertSame(route('integrations.changes.show', $change->id), $waiting->address);
        $this->assertSame([], $this->waitingFor($this->newActor(), IntegrationChange::class));
        $this->assertOnlyItsAskerFinds($this->owner, IntegrationChange::class);

        $this->travelTo($change->expires_at->addMinute());

        $this->assertSame([], $this->waitingFor($this->owner, IntegrationChange::class));
    }
}
