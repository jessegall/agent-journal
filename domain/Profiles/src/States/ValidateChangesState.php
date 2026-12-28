<?php

declare(strict_types=1);

namespace Domain\Profiles\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Generator;
use Override;

/**
 * Holds an agent that changed files to its profile's requirements: refuses a stop until each passed since the last change,
 * and lets the agent stop after a few refusals, notifying the profile's owner. One per agent, beside the profile's root.
 */
#[State(AgentActorType::class, 'profiles.validate_changes', uniqueBy: new Some([]))]
final class ValidateChangesState extends ActorState
{
    /**
     * How many stops in a row are refused; the next one goes through.
     */
    private const int REFUSED_STOPS_LIMIT = 3;

    /**
     * The commands of the requirements that passed since the last change.
     *
     * @var list<string>
     */
    public array $passed = [];

    /**
     * How many stops were refused since the last change.
     */
    public int $refusedStops = 0;

    /**
     * Whether the checks of the changes are over: passed, or given up after the refused stops.
     */
    public bool $isDone = false;

    public function __construct(
        private readonly ShellSegmentReader $segments,
        private readonly ActorNameReader $names,
        private readonly NotificationsApi $notifications,
    ) {}

    /**
     * Makes every requirement due again for the new change.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->passed = [];
        $this->refusedStops = 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Hooks ]----------

    /**
     * Sends the agent back to the requirements that have not passed; after a few times it lets it stop and notifies the
     * profile's owner. A stop with nothing due ends the checks once it goes through.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        foreach ($this->profile() as $profile) {
            $due = $this->dueRequirements($profile);

            if ($due !== []) {
                yield from $this->refuseWhileDue($due, $profile);

                return;
            }
        }

        yield new OnDelivery($this->endValidation(...));
    }

    // ----------[ Events ]----------

    /**
     * Keeps a background command of the agent that ended well.
     *
     * @param  ShellSegmentStopped  $event
     * @return iterable<never>
     */
    #[ForActor('actorId')]
    public function onShellSegmentStopped(ShellSegmentStopped $event): iterable
    {
        if ($event->actorId->isSameAs(Option::fromValue($this->actorId))) {
            $this->keepWhenPassed($event->segmentId, $event->exitCode);
        }

        return [];
    }

    /**
     * Keeps the commands of the agent's shell line that ended well.
     *
     * @param  LineSegmentsStopped  $event
     * @return iterable<never>
     */
    #[ForActor('actorId')]
    public function onLineSegmentsStopped(LineSegmentsStopped $event): iterable
    {
        if ($event->actorId === $this->actorId) {
            foreach ($event->exitCodes as $segmentId => $exitCode) {
                $this->keepWhenPassed($segmentId, $exitCode);
            }
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Refuses the stop while requirements are due; after a few times it lets the agent stop and notifies the profile's
     * owner.
     *
     * @param  list<ProfileRequirementData>  $due
     * @param  Profile  $profile
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    private function refuseWhileDue(array $due, Profile $profile): Generator
    {
        if ($this->refusedStops >= self::REFUSED_STOPS_LIMIT) {
            yield new OnDelivery(fn (): iterable => $this->giveUp($profile, $due));

            return;
        }

        $refusal = StateResponse::refuseStop(self::refusalFor($due));

        yield $refusal;
        yield new OnDelivery($this->countRefusedStop(...), new Some($refusal));
    }

    /**
     * Counts a stop that was refused for a requirement that is due.
     *
     * @return iterable<never>
     */
    private function countRefusedStop(): iterable
    {
        $this->refusedStops++;

        return [];
    }

    /**
     * Ends the checks, as the agent stopped with nothing due.
     *
     * @return iterable<never>
     */
    private function endValidation(): iterable
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Ends the checks once the stop goes through, and notifies the owner of the profile of the requirements that did not pass.
     *
     * @param  Profile  $profile
     * @param  list<ProfileRequirementData>  $due
     * @return iterable<never>
     */
    private function giveUp(Profile $profile, array $due): iterable
    {
        $this->isDone = true;

        $agentName = $this->names->namesOf([$this->actorId])[$this->actorId]
            ?? __('profiles.notices.failed_requirements.agent_name');

        $title = self::noticeTitle($agentName);
        $text = self::noticeText($profile->asResource(), array_column($due, 'name'));

        $this->notifications->create($title, $text, $profile->actor_id);

        return [];
    }

    /**
     * The title of the notification, which names the agent.
     */
    private static function noticeTitle(string $agentName): string
    {
        return __('profiles.notices.failed_requirements.title', ['agent_name' => $agentName]);
    }

    /**
     * The text of the notification, which names the profile and the requirements that did not pass.
     *
     * @param  ProfileResource  $profile
     * @param  list<string>  $requirementNames
     * @return string
     */
    private static function noticeText(ProfileResource $profile, array $requirementNames): string
    {
        $requirements = implode(', ', $requirementNames);

        return __('profiles.notices.failed_requirements.text', [
            'profile' => $profile->name,
            'requirements' => $requirements,
        ]);
    }

    /**
     * Keeps the command when it ended well and the agent ran it itself, not a native child of it.
     */
    private function keepWhenPassed(string $segmentId, int $exitCode): void
    {
        if ($exitCode === 0) {
            $this->segments->segment($segmentId)
                ->filterNot(static fn (ShellSegmentTime $segment): bool => $segment->isOfNative)
                ->forAll($this->keepPassed(...));
        }
    }

    /**
     * Keeps that the command passed, and ends the checks once no requirement is due.
     */
    private function keepPassed(ShellSegmentTime $segment): void
    {
        $this->passed[] = trim($segment->text);

        $this->isDone = $this->profile()->map($this->dueRequirements(...))->getOrElse([]) === [];
    }

    /**
     * The profile's requirements that have not passed since the last change.
     *
     * @param  Profile  $profile
     * @return list<ProfileRequirementData>
     */
    private function dueRequirements(Profile $profile): array
    {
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
        $lines = array_map(
            static fn (
                ProfileRequirementData $requirement,
            ): string => "- {$requirement->name}: `{$requirement->command}`",
            $due,
        );

        return implode("\n", [__('profiles.prompts.requirements'), ...$lines]);
    }

    /**
     * The profile the agent works by, if it has one.
     *
     * @return Option<Profile>
     */
    private function profile(): Option
    {
        return Profile::query()->forAgent($this->actorId)->option();
    }
}
