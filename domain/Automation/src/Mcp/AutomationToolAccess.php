<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\CheckRunners;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\Reach;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Str;

/** Limits automation tools to the verified home of the acting agent. */
final readonly class AutomationToolAccess
{
    public function __construct(
        private CurrentActor $current,
        private CurrentInbox $inbox,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private AutomationAccess $access,
        private CheckRunners $checks,
    ) {}

    /**
     * The verified home, which a caller may also name explicitly.
     *
     * @param  Option<string>  $requestedHome
     * @return RecordReference
     */
    public function home(Option $requestedHome = new None()): RecordReference
    {
        $inboxId = $this->inbox->id()->getOrThrow(AutomationRefused::withoutHome());
        $home = RecordReference::to(Inbox::class, $inboxId);

        if ($requestedHome->reject($home->toText())->isDefined()) {
            throw AutomationRefused::outsideHome();
        }

        return $home;
    }

    /**
     * The verified home when the actor can read it.
     *
     * @param  Option<string>  $requestedHome
     * @return RecordReference
     */
    public function readableHome(Option $requestedHome = new None()): RecordReference
    {
        $home = $this->home($requestedHome);

        if (! $this->places->mayRead($this->current->actor(), $home)) {
            throw AutomationRefused::outsideHome();
        }

        return $home;
    }

    /** The automation in the verified home, without exposing records from elsewhere. */
    public function automationIn(RecordReference $home, string $automationId): Automation
    {
        return Automation::query()->in($home)->whereKey($automationId)->firstOrFail();
    }

    /**
     * Keeps the verified home and interprets an additional inbox as part of the definition.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function definitionInHome(array $arguments): array
    {
        $home = $this->home();
        $homeText = $home->toText();
        $given = $arguments['place'] ?? $homeText;

        if (is_string($given)) {
            $given = Option::fromValue($given)->getOrElse($homeText);
        }

        $arguments['place'] = $homeText;

        if ($given === $homeText || $given === $home->id) {
            return $arguments;
        }

        if (Str::isUlid($given)) {
            $other = RecordReference::to(Inbox::class, $given);
        } else {
            $other = RecordReference::findInText($given)->getOrThrow(AutomationRefused::outsideHome());
        }

        if (! $other->isOf(Inbox::class)) {
            throw AutomationRefused::outsideHome();
        }

        if (in_array($arguments['trigger']['type'] ?? null, ['said', 'event'], true)) {
            $arguments['trigger']['source'] ??= $other->id;
        } else {
            $arguments['action']['input']['to'] ??= $other->id;
        }

        return $arguments;
    }

    /** Whether the tool actor may read the other places in this definition. */
    public function mayReadReach(Reach $reach): bool
    {
        $actor = $this->current->actor();

        return $reach->isReadableBy($actor, $this->places)
            && $reach->check->filterNot($this->checks->allows($actor, ?))->isEmpty();
    }

    /** Whether the tool actor may read the recorded places of a run. */
    public function mayReadRun(AutomationRun $run): bool
    {
        return $run->reachIsReadableBy($this->current->actor(), $this->places);
    }

    /** Omits details of places the agent cannot read. */
    public function safeResult(mixed $result): mixed
    {
        if ($result instanceof AutomationResource) {
            $home = RecordReference::fromText($result->place);
            $reach = Reach::of($result->trigger, $result->action, $home);

            if (! $this->mayReadReach($reach)) {
                return [
                    'id' => $result->id,
                    'version' => $result->version,
                    'status' => $result->status->value,
                ];
            }
        }

        if ($result instanceof AutomationRunResource) {
            $readable = AutomationRun::findById($result->id)->filter($this->mayReadRun(...));

            if ($readable->isEmpty()) {
                return [
                    'id' => $result->id,
                    'status' => $result->status->value,
                ];
            }
        }

        return $result;
    }

    /** Refuses agent control of work outside the chat without a decision on its reach. */
    public function assertMayStart(Automation $automation): void
    {
        $automation->assertDecisionAllowsWork();

        if ($automation->decision->is(ReachDecision::None)
            && ($automation->reach()->leavesHome()
                || $this->access->isOutsideHome($automation->action, $automation->actor_id))) {
            throw AutomationRefused::outsideHome();
        }
    }

    /** Whether the action is available and stays in the home. */
    public function actsInHome(string $key): bool
    {
        return Option::fromArraysValue($this->actions->all(), $key)
            ->filter(static fn (Action $action): bool => $action instanceof ActsInHome)
            ->isDefined();
    }

    /**
     * The actions tools can use in the verified home.
     *
     * @return array<string, ActionDescriptionData>
     */
    public function actionsInHome(): array
    {
        $choices = array_filter(
            $this->actions->all(),
            static fn (Action $action): bool => $action instanceof ActsInHome,
        );

        return array_map(static fn (Action $action): ActionDescriptionData => $action->describe(), $choices);
    }
}
