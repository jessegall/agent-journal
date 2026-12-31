<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Setups\Enums\SetupRunStatus;
use App\Http\Middleware\RecordSetupStep;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordSetupStep::class)]
final class RecordSetupStepTest extends EngineTestCase
{
    public function test_opening_a_stage_of_a_setup_records_the_stage_reached(): void
    {
        $user = $this->actor();

        $this->get(route('setup.accounts'))->assertOk();

        $this->assertDatabaseHas('setup_runs', [
            'actor_id' => $user->actorId(),
            'setup' => 'welcome',
            'status' => SetupRunStatus::InProgress->value,
            'stage' => 2,
        ]);
    }

    public function test_opening_the_last_page_of_a_setup_completes_it(): void
    {
        $user = $this->actor();

        $this->get(route('setup.security'));
        $this->get(route('setup.done'))->assertOk();

        $this->assertDatabaseHas('setup_runs', [
            'actor_id' => $user->actorId(),
            'setup' => 'first-account',
            'status' => SetupRunStatus::Completed->value,
        ]);
    }
}
