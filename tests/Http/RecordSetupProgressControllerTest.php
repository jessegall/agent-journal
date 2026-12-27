<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Setups\Enums\SetupRunStatus;
use App\Http\Controllers\Setup\RecordSetupProgressController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordSetupProgressController::class)]
final class RecordSetupProgressControllerTest extends EngineTestCase
{
    public function test_a_skip_records_the_setup_skipped_and_goes_home(): void
    {
        $user = $this->actor();

        $this->post(route('setups.update', 'welcome'), ['change' => 'skip'])->assertRedirect(route('home'));

        $this->assertDatabaseHas('setup_runs', [
            'actor_id' => $user->actorId(),
            'status' => SetupRunStatus::Skipped->value,
        ]);
    }

    public function test_a_restart_goes_to_the_setups_first_stage(): void
    {
        $this->actor();

        $this->post(route('setups.update', 'welcome'), ['change' => 'restart'])->assertRedirect(route('setup.connect'));
    }

    public function test_a_setup_the_journal_does_not_offer_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling()->post(route('setups.update', 'unknown'), ['change' => 'skip'])->assertNotFound();
    }
}
