<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Http\Enums\PageData;
use App\Http\Events\LiveValueInvalidated;
use App\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Setups\Events\SetupChanged;
use App\Setups\Exceptions\SetupRefused;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner's choice moves the run to the step it leads to; a choice the step does not offer is refused.
 */
#[TestsCommand(ChooseSetupActionCommand::class)]
final class ChooseSetupActionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_choice_moves_the_run_to_the_step_it_leads_to(): void
    {
        $run = $this->offeredRun();

        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));

        $run->refresh();
        $this->assertSame(['connect', 2], [$run->step_key, $run->revision]);
    }

    public function test_the_move_refreshes_the_open_pages_of_that_run_alone(): void
    {
        $run = $this->offeredRun();
        $this->journal->observeEvents(SetupChanged::class);
        Event::fake([LiveValueInvalidated::class]);

        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));

        $runEvent = PageData::SetupRun->eventNameFor($run->id);
        $this->journal->assertEvent(SetupChanged::class, fn (SetupChanged $changed) => $changed->eventName() === $runEvent);
        Event::assertDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $change) => $change->broadcastAs() === $runEvent,
        );
    }

    public function test_a_choice_the_step_does_not_offer_is_refused(): void
    {
        $run = $this->offeredRun();

        $this->expectException(SetupRefused::class);

        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'elsewhere'));
    }

    /**
     * The owner's welcome run, as the Setups list offers it.
     */
    private function offeredRun(): SetupRun
    {
        $this->journal->owner()->asOwner(new EnterSetupsCommand());

        return SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
    }
}
