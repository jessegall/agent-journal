<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ActsInPlace;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;

/** Limits automation tools to the verified home of the acting agent. */
final readonly class AutomationToolAccess
{
    public function __construct(
        private CurrentActor $current,
        private CurrentInbox $inbox,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
    ) {}

    /** The verified home, which a caller may also name explicitly. */
    public function home(string $place = ''): RecordReference
    {
        $inboxId = $this->inbox->id()->getOrThrow(AutomationRefused::withoutHome());
        $home = RecordReference::to(Inbox::class, $inboxId);

        if ($place !== '' && $place !== $home->toText()) {
            throw AutomationRefused::outsideHome();
        }

        return $home;
    }

    /** The verified home when the actor can read it. */
    public function readableHome(string $place = ''): RecordReference
    {
        $home = $this->home($place);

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

    /** Checks that an action stays within the verified home. */
    public function assertActsInHome(string $key): void
    {
        if (! $this->actions->actionOf($key) instanceof ActsInPlace) {
            throw AutomationRefused::outsideHome();
        }
    }

    /** Whether the action is available and stays in the home. */
    public function actsInHome(string $key): bool
    {
        return Option::fromArraysValue($this->actions->all(), $key)
            ->filter(static fn (Action $action): bool => $action instanceof ActsInPlace)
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
            static fn (Action $action): bool => $action instanceof ActsInPlace,
        );

        return array_map(static fn (Action $action): ActionDescriptionData => $action->describe(), $choices);
    }
}
