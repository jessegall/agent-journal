<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\RecordSetupStep;

#[Tests(RecordSetupStep::class)]
final class RecordSetupStepTest extends EngineTestCase
{
    public function test_opening_a_stage_of_a_setup_records_the_stage_reached(): void
    {
        $user = $this->actor();

        $this->get(route('setup.accounts'))->assertOk();

        $this->assertDatabaseHas('setup_runs', [
            'actor_id' => $user->getKey(),
            'setup' => 'welcome',
            'status' => SetupRunStatus::InProgress->value,
            'stage' => 4,
        ]);
    }
}
