<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\HandAutomationDraft\HandAutomationDraftCommand;
use Domain\Automation\Commands\MoveAutomationDraft\MoveAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Data\DraftAskData;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Http\Support\AutomationHomePages;
use Domain\Automation\Http\Support\DraftApprovalReader;
use Domain\Automation\Http\Support\DraftEditorReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationNamer;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\ServiceRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads a draft as its page shows it to the viewer.
 */
#[Scoped]
final readonly class AutomationDraftReader
{
    public function __construct(
        private AutomationHomePages $homes,
        private DraftAccess $access,
        private AutomationNamer $names,
        private DraftGapFinder $gaps,
        private ServiceRegistry $services,
        private ActionRegistry $actions,
        private DraftApprovalReader $approvals,
        private DraftEditorReader $editors,
        private ActorNameReader $actors,
        private CurrentActor $current,
    ) {}

    /**
     * The draft for its page, which is not found for who may not see its chat.
     */
    public function dataOf(AutomationDraft $draft): AutomationDraftData
    {
        return $this->findData($draft)->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The draft for the viewer; none for who may not see its chat.
     *
     * @param  AutomationDraft  $draft
     * @return Option<AutomationDraftData>
     */
    public function findData(AutomationDraft $draft): Option
    {
        return Option::fromArraysValue($this->findEach(new Collection([$draft])), $draft->id);
    }

    /**
     * Each of the drafts for the viewer, by its id; one whose chat they may not see is left out.
     *
     * @param  Collection<int, AutomationDraft>  $drafts
     * @return array<string, AutomationDraftData>
     */
    public function findEach(Collection $drafts): array
    {
        $places = $drafts->map(static fn (AutomationDraft $draft): string => $draft->place)->unique();
        $labels = $this->homes->openedPlaces($this->current->actor(), $places->values()->all());
        $editorMarks = $this->editors->marksOf($drafts);
        $shown = $drafts->filter(static fn (AutomationDraft $draft): bool => array_key_exists($draft->place, $labels));
        $chatMarks = $this->chatMarksOf($shown);
        $found = [];

        foreach ($shown as $draft) {
            $marks = [
                'chatMark' => Option::fromArraysValue($chatMarks, $draft->place),
                'editorMark' => Option::fromArraysValue($editorMarks, $draft->id),
            ];

            $found[$draft->id] = $this->dataIn($draft, $labels[$draft->place], $marks);
        }

        return $found;
    }

    /**
     * The mark of the agent that works in each chat of the drafts, keyed by the reference of the chat.
     *
     * @param  Collection<int, AutomationDraft>  $drafts
     * @return array<string, DriverMarkData>
     */
    private function chatMarksOf(Collection $drafts): array
    {
        $marks = [];

        $homes = $drafts->unique('place')
            ->map(static fn (AutomationDraft $draft): RecordReference => $draft->homeReference());

        foreach ($homes->groupBy('type') as $type => $places) {
            foreach ($this->homes->forType($type) as $page) {
                $marks += $page->agentMarksOf($places->values()->all());
            }
        }

        return $marks;
    }

    /**
     * The draft in the chat, without its fields when it names a chat or a folder the viewer may not see.
     *
     * @param  AutomationDraft  $draft
     * @param  string  $chat
     * @param  array{chatMark: Option<DriverMarkData>, editorMark: Option<DriverMarkData>}  $marks
     * @return AutomationDraftData
     */
    private function dataIn(AutomationDraft $draft, string $chat, array $marks): AutomationDraftData
    {
        $viewer = $this->current->actor();
        $definition = $draft->definition();
        $home = $draft->homeReference();
        $left = $this->gaps->in($definition, $home);
        $mayRead = $this->access->mayReadDefinition($viewer, $definition);
        $missing = $this->missingOf($mayRead, $definition, $home, $left);
        $lastRun = $draft->lastRun();
        $approvals = $this->approvals->approvalsOf($draft, $viewer);

        $frame = [
            ...self::frameOf($draft, $chat, $left),
            'run' => self::onlyComplete(self::runActionOf($draft, $lastRun), $missing),
            ...$marks,
            'ask' => $this->askOf($draft, $viewer, $marks['chatMark']),
            'isWriting' => $left !== [] && $this->editors->isWriting($draft),
            'recipient' => $this->actors->nameOrGone($draft->actor_id),
            'turnOn' => self::onlyComplete(self::turnOnActionOf($draft, $approvals !== []), $missing),
        ];

        if (! $mayRead) {
            return self::restrictedData($frame);
        }

        $services = $definition->services();
        $standings = $this->services->standingsOf($services, $home);
        $actionKey = $definition->actionKey()->getOrElse('');
        $inputNames = DraftGapFinder::inputNames($this->actions->available($actionKey));

        return AutomationDraftData::from([
            ...$frame,
            'title' => $definition->title(),
            'name' => $this->shownName($definition),
            'trigger' => $definition->trigger(),
            'actionKey' => $actionKey,
            'actionInput' => $definition->input($inputNames),
            'limit' => $definition->limit(),
            'integrations' => AutomationIntegrationData::listOf($services, $standings, $viewer->actorId()),
            'left' => $left,
            'canChange' => $this->access->mayChange($viewer, $draft),
            'lastRun' => $lastRun->map(DraftRunData::of(...)),
            'approvals' => $approvals,
        ]);
    }

    /**
     * Leaves the draft to the agent of its chat, for who may change it while no agent has it.
     *
     * @param  AutomationDraft  $draft
     * @param  Actor  $viewer
     * @param  Option<DriverMarkData>  $chatMark
     * @return Option<DraftAskData>
     */
    private function askOf(AutomationDraft $draft, Actor $viewer, Option $chatMark = new None()): Option
    {
        if ($draft->agent_actor_id->isDefined() || ! $this->access->mayChange($viewer, $draft)) {
            return new None();
        }

        return $chatMark->map(static fn (): DraftAskData => DraftAskData::from([
            'href' => self::quietly(HandAutomationDraftCommand::class, $draft),
            'inboxId' => $draft->homeReference()->id,
        ]));
    }

    /**
     * Deletes the draft once it is confirmed.
     */
    public static function deleteActionOf(AutomationDraft $draft): PageActionData
    {
        return PageActionData::deleteThrough(
            DeleteAutomationDraftCommand::class,
            $draft->id,
            __('automation.draft.delete_question'),
            __('automation.draft.deleted'),
        );
    }

    /**
     * The name the draft has now, or that it is a new one.
     */
    public function shownName(DraftDefinition $definition): string
    {
        return Option::fromValue($this->names->nameOf($definition))->getOrElse(__('automation.draft.new'));
    }

    /**
     * What everyone who sees the draft reads of it, with the actions on it.
     *
     * @param  AutomationDraft  $draft
     * @param  string  $chat
     * @param  list<string>  $left
     * @return array<string, mixed>
     */
    private static function frameOf(AutomationDraft $draft, string $chat, array $left): array
    {
        return [
            'id' => $draft->id,
            'version' => $draft->version,
            'chat' => $chat,
            'place' => $draft->place,
            'leftLabel' => trans_choice('automation.draft.left', count($left)),
            'changeHref' => self::quietly(ChangeAutomationDraftCommand::class, $draft),
            'moveHref' => self::quietly(MoveAutomationDraftCommand::class, $draft),
            'delete' => self::deleteActionOf($draft),
        ];
    }

    /**
     * The draft without its fields.
     *
     * @param  array<string, mixed>  $frame
     * @return AutomationDraftData
     */
    private static function restrictedData(array $frame): AutomationDraftData
    {
        return AutomationDraftData::from([
            ...$frame,
            'title' => '',
            'name' => __('automation.restricted'),
            'trigger' => [],
            'actionKey' => '',
            'limit' => Limit::None,
            'restricted' => true,
        ]);
    }

    /**
     * Why the draft cannot run yet: which integrations it waits for when only those are left, or else how much is left;
     * empty for a draft that is complete.
     *
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $home
     * @param  list<string>  $left
     * @return string
     */
    private function missingFrom(DraftDefinition $definition, RecordReference $home, array $left): string
    {
        $obstacles = $this->services->obstaclesOf($definition->services(), $home);
        $isOnlyServices = $obstacles !== [] && count($obstacles) === count($left);

        if ($isOnlyServices) {
            return implode(' · ', $obstacles);
        }

        return self::missingCount($left);
    }

    /**
     * How many fields are left; empty for a draft that is complete.
     *
     * @param  list<string>  $left
     * @return string
     */
    private static function missingCount(array $left): string
    {
        if ($left === []) {
            return '';
        }

        return trans_choice('automation.draft.left', count($left));
    }

    /**
     * The action, which cannot be chosen while something is missing.
     */
    private static function onlyComplete(PageActionData $action, string $missing): PageActionData
    {
        if ($missing === '') {
            return $action;
        }

        return $action->withDisabledReason($missing);
    }

    /**
     * Turns the draft into an automation as it is shown, which approves what an agent put in it.
     */
    private static function turnOnActionOf(AutomationDraft $draft, bool $isApproval): PageActionData
    {
        $label = $isApproval ? __('automation.chat.approve') : __('automation.draft.turn_on');

        return PageActionData::ofCommand(
            $label,
            TurnOnAutomationDraftCommand::class,
            $draft->id,
            ['version' => $draft->version],
        );
    }

    /**
     * Runs the draft once as it is shown; pressed twice for the same run it runs once.
     *
     * @param  AutomationDraft  $draft
     * @param  Option<AutomationRun>  $lastRun
     * @return PageActionData
     */
    private static function runActionOf(AutomationDraft $draft, Option $lastRun = new None()): PageActionData
    {
        $after = $lastRun->map(static fn (AutomationRun $run): string => $run->id)->getOrElse('none');

        $action = PageActionData::ofCommand(
            __('automation.run.now'),
            RunAutomationDraftCommand::class,
            $draft->id,
            [
                'version' => $draft->version,
                'requestKey' => "draft:{$draft->version}:{$after}",
            ],
        );

        $running = $lastRun->filter(static fn (AutomationRun $run): bool => $run->status->is(RunStatus::Waiting));

        if ($running->isDefined()) {
            return $action->withDisabledReason(__('automation.refused.still_running'));
        }

        return $action;
    }

    /**
     * The address that saves something of the draft without a notice.
     *
     * @param  class-string<ChangeAutomationDraftCommand|HandAutomationDraftCommand|MoveAutomationDraftCommand>  $command
     * @param  AutomationDraft  $draft
     * @return string
     */
    private static function quietly(string $command, AutomationDraft $draft): string
    {
        return ReaderActionAddress::of($command, $draft->id, ReaderActionAddress::QUIET);
    }

    /**
     * What the draft still misses.
     *
     * @param  bool  $mayRead
     * @param  DraftDefinition  $definition
     * @param  RecordReference  $home
     * @param  list<string>  $left
     * @return string
     */
    private function missingOf(bool $mayRead, DraftDefinition $definition, RecordReference $home, array $left): string
    {
        if ($mayRead) {
            return $this->missingFrom($definition, $home, $left);
        }

        return self::missingCount($left);
    }
}
