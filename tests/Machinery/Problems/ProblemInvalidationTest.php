<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Events\Messages\MessageRead;
use App\Events\Problems\ProblemChanged;
use App\Events\Problems\ProblemPreferencesChanged;
use App\Events\Settings\SettingsChanged;
use App\Events\Web\PageChanged;
use App\Listeners\Problems\NotifyProblemHandoffRead;
use App\Listeners\Problems\NotifyProblemOwner;
use App\Listeners\Problems\NotifyProblemSetting;
use App\Models\Problems\Problem;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Enums\ProblemType;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemSubject;
use App\Settings\Enums\SettingTarget;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A committed problem change, preference change, fix setting change and the recipient's read of a handoff each tell
 * only the owner's pages to read again, with nothing of the problem in the signal; another setting or another reader
 * tells no one (stories 'An owner changes Settings in another tab', 'A recipient reads the handoff', 'No live
 * invalidation includes problem content').
 */
#[TestsMachinery(NotifyProblemOwner::class)]
final class ProblemInvalidationTest extends TestCase
{
    use RefreshHookDatabase;

    private ActorReference $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->owner = $this->app->make(JournalAdmission::class)->owner();
        Event::fake([PageChanged::class]);
    }

    public function test_problem_and_preference_changes_tell_only_the_owner_with_an_empty_signal(): void
    {
        $owner = $this->app->make(NotifyProblemOwner::class);

        $owner->handle(new ProblemChanged('01JPROBLEM0000000000000001', ProblemTransitionType::New, 'secret words'));
        $owner->handle(new ProblemPreferencesChanged($this->owner));

        Event::assertDispatchedTimes(PageChanged::class, 2);
        Event::assertDispatched(PageChanged::class, fn (PageChanged $signal) => $signal->userIds === [
            $this->owner->actorId(),
        ] && ! str_contains((string) json_encode($signal->broadcastWith()), 'secret'));
    }

    public function test_only_the_fix_setting_tells_the_owner(): void
    {
        $setting = $this->app->make(NotifyProblemSetting::class);

        $setting->handle(new SettingsChanged('Core', SettingTarget::Setting, 'display_name', 2));
        $setting->handle(new SettingsChanged('Core', SettingTarget::Setting, 'fix_known_problems', 3));

        Event::assertDispatchedTimes(PageChanged::class, 1);
    }

    public function test_only_the_recipients_read_of_the_handoff_tells_the_owner(): void
    {
        $agent = ActorReference::forAgent('01JAGENT000000000000000001');
        $problem = Problem::create(new ProblemObservation(
            new ProblemSubject(ProblemType::HostLink, '01JHOST0000000000000000001'),
            ProblemSeverity::Error,
            'Host mac-1.home',
            CarbonImmutable::parse('2026-11-28 15:13:00'),
            'The host mac-1.home has failed to reach the journal',
            ProblemReason::CallRefused,
            "The journal refused the host's call (status 500).",
            'Check that the machine is awake and online.',
            null,
            null,
        ));
        $problem->handOff($agent, '01JINBOX000000000000000001', 'ask-1');
        $problem->linkHandoffMessage('01JMESSAGE0000000000000001');
        $read = $this->app->make(NotifyProblemHandoffRead::class);

        $read->handle(new MessageRead('01JMESSAGE0000000000000001', '01JINBOX000000000000000001', $this->owner));
        $read->handle(new MessageRead('01JMESSAGE0000000000000001', '01JINBOX000000000000000001', $agent));

        Event::assertDispatchedTimes(PageChanged::class, 1);
    }
}
