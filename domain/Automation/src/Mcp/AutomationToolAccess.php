<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\RestrictedAutomationData;
use Domain\Automation\Data\RestrictedRunData;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\ApprovalAccess;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\HomeAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\Reach;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Limits automation tools to the verified home of the acting agent and the other chats of its user.
 */
#[Scoped]
final readonly class AutomationToolAccess
{
    public function __construct(
        private CurrentActor $current,
        private CurrentInbox $inbox,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private HomeAccess $homeAccess,
        private DraftAccess $draftAccess,
        private ReachAccess $reachAccess,
        private ApprovalAccess $approvalAccess,
        private ServiceRegistry $services,
    ) {}

    /**
     * The verified home, or the other chat of its user the caller names.
     *
     * @param  Option<string>  $chat
     * @return RecordReference
     */
    public function home(Option $chat = new None()): RecordReference
    {
        $inboxId = $this->inbox->id()->getOrThrow(AutomationRefused::withoutHome());
        $home = RecordReference::to(Inbox::class, $inboxId);

        foreach ($chat as $text) {
            $named = self::inboxNamed($text)->getOrThrow(AutomationRefused::notYourUsersChat());

            if (! $home->equals($named)) {
                $this->homeAccess->assertChatOfItsUser($this->current->actor(), $named);
            }

            return $named;
        }

        return $home;
    }

    /**
     * The home whose automations the actor can read, which a caller may also name as its place.
     *
     * @param  Option<string>  $chat
     * @param  Option<string>  $place
     * @return RecordReference
     */
    public function readableHome(Option $chat = new None(), Option $place = new None()): RecordReference
    {
        $home = $this->home($chat);

        $isAnotherPlace = $place->reject($home->toText())->isDefined();

        if ($isAnotherPlace || ! $this->isReadable($home)) {
            throw AutomationRefused::outsideHome();
        }

        return $home;
    }

    /**
     * Whether the actor may read the home, here or elsewhere.
     */
    private function isReadable(RecordReference $home): bool
    {
        return $this->isElsewhere($home) || $this->places->mayRead($this->current->actor(), $home);
    }

    /**
     * The automations of the home; in another chat the actor does not take part in only those it made.
     *
     * @param  RecordReference  $home
     * @return Builder<Automation>
     */
    public function automationsIn(RecordReference $home): Builder
    {
        $automations = Automation::offeredQuery()->in($home);

        if ($this->isOutsider($home)) {
            return $automations->forActor($this->current->actor());
        }

        return $automations;
    }

    /**
     * The drafts of the home; in another chat the actor does not take part in only those it made.
     *
     * @param  RecordReference  $home
     * @return Builder<AutomationDraft>
     */
    public function draftsIn(RecordReference $home): Builder
    {
        $drafts = AutomationDraft::query()->in($home);

        if ($this->isOutsider($home)) {
            return $drafts->forActor($this->current->actor());
        }

        return $drafts;
    }

    /**
     * Whether the home is another chat, which the tool actor does not take part in.
     */
    private function isOutsider(RecordReference $home): bool
    {
        return $this->isElsewhere($home) && ! $this->places->mayWrite($this->current->actor(), $home);
    }

    /**
     * Whether the tool actor may read every chat and folder the draft names.
     */
    public function mayReadDraft(AutomationDraft $draft): bool
    {
        return $this->draftAccess->mayReadDefinition($this->current->actor(), $draft->definition());
    }

    /**
     * The automation in the home, without exposing records from elsewhere.
     */
    public function automationIn(RecordReference $home, string $automationId): Automation
    {
        return $this->automationsIn($home)->whereKey($automationId)->firstOrFail();
    }

    /**
     * Keeps the home, which `chat` may name, and interprets an additional inbox as part of the definition.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function definitionInHome(array $arguments): array
    {
        $home = $this->home(Option::fromArraysValue($arguments, 'chat'));
        $homeText = $home->toText();
        $given = $arguments['place'] ?? $homeText;

        if (is_string($given)) {
            $given = Option::fromValue($given)->getOrElse($homeText);
        }

        $arguments['place'] = $homeText;

        unset($arguments['chat']);

        if ($given === $homeText || $given === $home->id) {
            return $arguments;
        }

        $other = self::inboxNamed($given)->getOrThrow(AutomationRefused::outsideHome());

        if (self::listensInChats($arguments)) {
            $arguments['trigger']['source'] ??= $other->id;
        } else {
            $field = Option::fromValue(Arr::get($arguments, 'action.key'))
                ->filter(is_string(...))
                ->flatMap($this->actions->available(...))
                ->flatMap(static fn (Action $action): Option => $action->chatField())
                ->getOrThrow(AutomationRefused::unavailableReach());

            $arguments['action']['input'][$field] ??= $other->id;
        }

        return $arguments;
    }

    /**
     * Whether the definition the caller gives waits for what happens in a chat.
     *
     * @param  array<string, mixed>  $arguments
     * @return bool
     */
    private static function listensInChats(array $arguments): bool
    {
        $given = $arguments['trigger']['type'] ?? null;

        if (! is_string($given)) {
            return false;
        }

        $type = TriggerType::tryFrom($given);

        return $type?->listensInChats() === true;
    }

    /**
     * Whether the tool actor may read the other places in this definition.
     */
    public function mayReadReach(Reach $reach): bool
    {
        return $this->reachAccess->mayRead($this->current->actor(), $reach);
    }

    /**
     * Whether the tool actor may read the recorded places of a run.
     */
    public function mayReadRun(AutomationRun $run): bool
    {
        return $run->reachIsReadableBy($this->current->actor(), $this->places);
    }

    /**
     * Omits details of places the agent cannot read.
     */
    public function safeResult(mixed $result): mixed
    {
        if ($result instanceof AutomationResource) {
            return $this->safeAutomation($result);
        }

        if ($result instanceof AutomationRunResource) {
            return $this->safeRun($result);
        }

        return $result;
    }

    /**
     * The automation, or only how it stands when it names a place the agent cannot read.
     *
     * @param  AutomationResource  $automation
     * @return AutomationResource|RestrictedAutomationData
     */
    private function safeAutomation(AutomationResource $automation): AutomationResource|RestrictedAutomationData
    {
        $home = RecordReference::fromText($automation->place);

        $chatId = $this->actions->chatReachedBy($automation->action->key, $automation->action->input);

        if ($this->mayReadReach(Reach::of($automation->trigger, $home, $chatId))) {
            return $automation;
        }

        return RestrictedAutomationData::from([
            'id' => $automation->id,
            'version' => $automation->version,
            'status' => $automation->status->value,
        ]);
    }

    /**
     * The run, or only how it ended when it worked in a place the agent cannot read.
     *
     * @param  AutomationRunResource  $run
     * @return AutomationRunResource|RestrictedRunData
     */
    private function safeRun(AutomationRunResource $run): AutomationRunResource|RestrictedRunData
    {
        if (AutomationRun::findById($run->id)->filter($this->mayReadRun(...))->isDefined()) {
            return $run;
        }

        return RestrictedRunData::from([
            'id' => $run->id,
            'status' => $run->status->value,
        ]);
    }

    /**
     * Refuses agent control of work outside the chat without a decision on its reach.
     */
    public function assertMayStart(Automation $automation): void
    {
        $automation->assertDecisionAllowsWork();

        if ($automation->decision->is(ReachDecision::None)
            && ($this->isElsewhere($automation->homeReference())
                || $automation->reach($this->actions)->leavesHome()
                || $this->approvalAccess->isOutsideHome($automation->action, $automation->actor_id))) {
            throw AutomationRefused::outsideHome();
        }
    }

    /**
     * Whether the actor works in another chat than this one.
     */
    private function isElsewhere(RecordReference $home): bool
    {
        return $this->homeAccess->otherChatOf($this->current->actor(), $home)->isDefined();
    }

    /**
     * The inbox a caller names by its id or its reference; none for any other record.
     *
     * @param  string  $text
     * @return Option<RecordReference>
     */
    private static function inboxNamed(string $text): Option
    {
        if (Str::isUlid($text)) {
            return new Some(RecordReference::to(Inbox::class, $text));
        }

        return RecordReference::findInText($text)
            ->filter(static fn (RecordReference $record): bool => $record->isOf(Inbox::class));
    }

    /**
     * Whether the action is available and stays in the home.
     */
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
            $this->actions->offered(),
            static fn (Action $action): bool => $action instanceof ActsInHome,
        );

        return array_map(static fn (Action $action): ActionDescriptionData => $action->describe(), $choices);
    }

    /**
     * The integrations it uses, each with its name, how far it is and how its changes are allowed.
     *
     * @param  Automation  $automation
     * @return list<array<string, string>>
     */
    public function integrationsOf(Automation $automation): array
    {
        $uses = $automation->services();
        $items = [];

        foreach ($this->services->standingsOf($uses, $automation->homeReference()) as $reference => $standing) {
            $items[] = [
                'integration' => $reference,
                'name' => $standing->name,
                'state' => $standing->state->value,
                'changes' => $uses->permissionOf($reference)->value,
            ];
        }

        return $items;
    }
}
