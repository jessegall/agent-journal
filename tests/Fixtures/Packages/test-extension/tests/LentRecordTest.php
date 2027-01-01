<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\TestExtension\Support\LentRecord;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LentRecord::class)]
#[RequiresOptionalDomain(PlansDomain::class)]
final class LentRecordTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsPlans;

    public function test_a_plan_is_lent_to_an_agent_and_taken_back(): void
    {
        $this->actor();

        $reader = $this->agentActor();
        $record = new RecordReference('plan', $this->plan()->id);
        $lent = $this->app->make(LentRecord::class);

        $lent->lend($record, $reader->actorId());

        $shared = RecordShare::query()->count();

        $lent->endShare($record, $reader->actorId());

        $this->assertSame([1, 0], [$shared, RecordShare::query()->count()]);
    }
}
