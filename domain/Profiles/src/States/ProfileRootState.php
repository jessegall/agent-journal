<?php

declare(strict_types=1);

namespace Domain\Profiles\States;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\Dtos\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\NotificationsApi;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Notices\FailedRequirementsNotice;
use PhpOption\Option;

/**
 * Holds an agent to its profile: refuses the tools it does not allow, and a stop before its requirements passed. The profile
 * counts as it is at each call.
 */
#[State(AgentRecipient::class, 'profiles.root', isRoot: true)]
final class ProfileRootState extends ActorState
{
    /**
     * How many stops in a row are refused while the agent changes nothing; the next one goes through.
     */
    private const int REFUSED_STOPS_LIMIT = 3;

    /**
     * Whether the agent changed a file since its requirements last passed.
     */
    public bool $hasChanges = false;

    /**
     * The commands of the requirements that passed since the last change.
     *
     * @var list<string>
     */
    public array $passed = [];

    /**
     * How many stops in a row were refused with no change in between.
     */
    public int $refusedStops = 0;

    public function __construct(
        private readonly ShellSegmentCache $segments,
        private readonly ActorNameReader $names,
        private readonly NotificationsApi $notifications,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Refuses a tool the agent's profile does not allow.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        $refusal = $this->profile()
            ->flatMap(static fn (Profile $profile): Option => $profile->access->refusalOf($call));

        foreach ($refusal as $reason) {
            return [
                StateResponse::deny($reason),
            ];
        }

        return [];
    }

    /**
     * Counts a file an edit tool changed at once, before the scan of the folder records it.
     *
     * @param  HookCall  $call
     * @return iterable<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        if ($call->targetFiles !== []) {
            $this->requireAgain();
        }

        return [];
    }

    /**
     * Sends the agent back to the requirements that have not passed; after a few times in a row it stops and the profile's
     * owner is notified.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse|CreateNotificationCommand>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        foreach ($this->profile() as $profile) {
            $due = $this->dueRequirements($profile);

            if ($due === []) {
                return;
            }

            if ($this->refusedStops >= self::REFUSED_STOPS_LIMIT) {
                $this->forgetChanges();

                yield $this->notifications->createNotificationCommand($this->noticeFor($profile, $due));

                return;
            }

            $this->refusedStops++;

            yield StateResponse::refuseStop(self::refusalFor($due));
        }
    }

    // ----------[ Events ]----------

    /**
     * Makes every requirement due again when the agent changed files, with whatever tool.
     *
     * @param  FileChangesRecorded  $event
     * @return iterable<never>
     */
    public function onFileChangesRecorded(FileChangesRecorded $event): iterable
    {
        $isSameActor = $event->actorId === $this->actorId;

        if ($isSameActor) {
            $this->requireAgain();
        }

        return [];
    }

    /**
     * Keeps a command of the agent that ended well, and has nothing due once every requirement did.
     *
     * @param  ShellSegmentStopped  $event
     * @return iterable<never>
     */
    public function onShellSegmentStopped(ShellSegmentStopped $event): iterable
    {
        $isOfActor = $this->segments->actorOf($event->segmentId)->getOrElse('') === $this->actorId;
        $hasPassed = $isOfActor && $event->exitCode === 0;

        if ($hasPassed) {
            $this->segments->segment($event->segmentId)->forAll($this->keepPassed(...));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The notice for the owner of the profile, which names the requirements that did not pass.
     *
     * @param  Profile  $profile
     * @param  list<ProfileRequirementData>  $due
     * @return CreateNotificationData
     */
    private function noticeFor(Profile $profile, array $due): CreateNotificationData
    {
        $agentName = $this->names->namesOf([$this->actorId])[$this->actorId] ?? __('profiles.states.root.notice_for.agent_name');

        return FailedRequirementsNotice::of($profile, $agentName, array_column($due, 'name'));
    }

    /**
     * Makes every requirement due, as after a change.
     */
    private function requireAgain(): void
    {
        $this->hasChanges = true;
        $this->passed = [];
        $this->refusedStops = 0;
    }

    /**
     * Has no requirement due until the next change.
     */
    private function forgetChanges(): void
    {
        $this->requireAgain();

        $this->hasChanges = false;
    }

    /**
     * Keeps that the command passed, and forgets the changes once no requirement is due.
     */
    private function keepPassed(ShellSegmentTime $segment): void
    {
        $this->passed[] = trim($segment->text);

        $due = $this->profile()->map($this->dueRequirements(...))->getOrElse([]);

        if ($due === []) {
            $this->forgetChanges();
        }
    }

    /**
     * The profile's requirements that have not passed since the last change; none while nothing changed.
     *
     * @param  Profile  $profile
     * @return list<ProfileRequirementData>
     */
    private function dueRequirements(Profile $profile): array
    {
        if (! $this->hasChanges) {
            return [];
        }

        $due = [];

        foreach ($profile->requirements as $requirement) {
            if (! $this->isPassed($requirement)) {
                $due[] = $requirement;
            }
        }

        return $due;
    }

    /**
     * Whether the requirement's command passed since the last change.
     */
    private function isPassed(ProfileRequirementData $requirement): bool
    {
        return in_array(trim($requirement->command), $this->passed, true);
    }

    /**
     * What the agent reads when it stops too early: each requirement that has not passed, with its command.
     *
     * @param  list<ProfileRequirementData>  $due
     * @return string
     */
    private static function refusalFor(array $due): string
    {
        $lines = array_map(static fn (ProfileRequirementData $requirement): string => "- {$requirement->name}: `{$requirement->command}`", $due);

        return implode("\n", [__('profiles.states.root.requirements_notice'), ...$lines]);
    }

    /**
     * The profile the agent works by, if it has one.
     *
     * @return Option<Profile>
     */
    private function profile(): Option
    {
        return Profile::query()->ofAgent($this->actorId)->option();
    }
}
