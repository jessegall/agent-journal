<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Machinery\Setups;

use App\Settings\Setting\SettingRegistry;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Setups\Models\SetupRun;
use Domain\Reporting\Http\Pages\UpdateReportsSetupPage;
use Domain\Reporting\Settings\ReporterConfiguration;
use Domain\Reporting\Setups\UpdateReportsSetup;
use Domain\Reporting\Tests\TestCase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The owner is offered the update reports setup beside the welcome; its one step says whether the reporter is on and
 * offers to turn it on when it is off.
 */
#[TestsMachinery(UpdateReportsSetup::class)]
final class UpdateReportsSetupTest extends TestCase
{
    use RefreshHookDatabase;

    private SetupRun $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutExceptionHandling();
        $this->journal->owner()->asOwner(new EnterSetupsCommand());
        $this->run = SetupRun::query()->acrossActors()->where('setup_key', UpdateReportsSetup::KEY)->sole();
    }

    public function test_its_step_shows_the_reporter_on_by_default(): void
    {
        $this->showStep()->assertInertia(
            fn (AssertableInertia $page) => $page->component(UpdateReportsSetupPage::COMPONENT, false)
                ->where('cursor.runId', $this->run->id)
                ->where('reporter.group', $this->settings()->reporter->key())
                ->where('reporter.isOn', true)
                ->etc(),
        );
    }

    public function test_with_the_reporter_switched_off_its_step_offers_to_turn_it_on(): void
    {
        $owner = $this->journal->service(SettingRegistry::class)->ownerOfDefinition($this->settings());
        $this->journal->switchGroupOff($owner, $this->settings()->reporter);

        $this->showStep()->assertInertia(
            fn (AssertableInertia $page) => $page->where('reporter.isOn', false)->etc(),
        );
    }

    private function showStep(): TestResponse
    {
        $address = route('setups.show', ['run' => $this->run->id]);

        return $this->actingAs($this->journal->ownerUser())->get($address);
    }

    private function settings(): ReporterConfiguration
    {
        return $this->journal->service(ReporterConfiguration::class);
    }
}
