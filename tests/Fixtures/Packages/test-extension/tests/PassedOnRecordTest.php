<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Models\RecordTransfer;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\TestExtension\Support\PassedOnRecord;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PassedOnRecord::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final class PassedOnRecordTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsPlans;

    public function test_a_plan_goes_on_to_the_next_agent(): void
    {
        $user = $this->actor();

        $next = $this->agentActor();
        $record = new RecordReference('plan', $this->plan()->id);

        $this->app->make(PassedOnRecord::class)->passOn($record, $user->actorId(), $next->actorId());

        $this->assertSame($next->actorId(), RecordTransfer::query()->sole()->receiver_actor_id);
    }
}
