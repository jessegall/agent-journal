<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\MoveAutomationDraft\MoveAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Data\DraftRunData;
use Domain\Automation\Data\DraftTriggerData;
use Domain\Automation\Http\Support\AutomationHomePages;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\AutomationNames;
use Domain\Automation\Support\AutomationServices;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGaps;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads a draft as its page shows it to the viewer.
 */
final readonly class AutomationDraftReader
{
    public function __construct(
        private AutomationHomePages $homes,
        private AutomationAccess $access,
        private AutomationNames $names,
        private DraftGaps $gaps,
        private AutomationServices $services,
        private ActionRegistry $actions,
        private CurrentActor $current,
    ) {}

    /**
     * The draft, without its fields when it names a chat or a folder the viewer may not see.
     */
    public function dataOf(AutomationDraft $draft): AutomationDraftData
    {
        $viewer = $this->current->actor();
        $labels = $this->homes->visiblePlaces($viewer, [$draft->place]);
        $chat = Option::fromArraysValue($labels, $draft->place)->getOrThrow(new NotFoundHttpException());
        $isReadable = $this->access->mayReadDefinition($viewer, $draft->definition());
        $shown = $isReadable ? $draft->definition() : new DraftDefinition();
        $home = $draft->homeReference();
        $services = $shown->services();
        $left = $this->gaps->in($draft->definition(), $home);
        $actionKey = $shown->actionKey()->getOrElse('');
        $lastRun = $draft->lastRun();

        return new AutomationDraftData(
            id: $draft->id,
            version: $draft->version,
            title: $shown->title(),
            name: $isReadable ? $this->shownName($shown) : __('automation.restricted'),
            chat: $chat,
            place: $draft->place,
            trigger: DraftTriggerData::from($shown->trigger()),
            actionKey: $actionKey,
            actionInput: $shown->input(DraftGaps::inputNames($this->actions->available($actionKey))),
            limit: $shown->limit(),
            integrations: AutomationIntegrationData::listOf(
                $services,
                $this->services->standingsOf($services, $home),
                $viewer->actorId(),
            ),
            left: $isReadable ? $left : [],
            leftLabel: trans_choice('automation.draft.left', count($left)),
            restricted: ! $isReadable,
            canChange: $isReadable && $this->access->mayChangeDraft($viewer, $draft),
            changeHref: self::quietly(ChangeAutomationDraftCommand::class, $draft),
            moveHref: self::quietly(MoveAutomationDraftCommand::class, $draft),
            turnOn: self::onlyComplete(self::turnOnActionOf($draft), $left),
            run: self::onlyComplete(self::runActionOf($draft, $lastRun), $left),
            delete: self::deleteActionOf($draft),
            lastRun: $isReadable ? $lastRun->map(DraftRunData::of(...)) : new None(),
        );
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
     * The action, which cannot be chosen while something is left.
     *
     * @param  PageActionData  $action
     * @param  list<string>  $left
     * @return PageActionData
     */
    private static function onlyComplete(PageActionData $action, array $left): PageActionData
    {
        if ($left === []) {
            return $action;
        }

        return $action->withDisabledReason(trans_choice('automation.draft.left', count($left)));
    }

    /**
     * Turns the draft into an automation as it is shown.
     */
    private static function turnOnActionOf(AutomationDraft $draft): PageActionData
    {
        return PageActionData::ofCommand(
            __('automation.chat.turn_on'),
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
    private static function runActionOf(AutomationDraft $draft, Option $lastRun): PageActionData
    {
        $after = $lastRun->map(static fn (AutomationRun $run): string => $run->id)->getOrElse('none');

        return PageActionData::ofCommand(
            __('automation.run.now'),
            RunAutomationDraftCommand::class,
            $draft->id,
            [
                'version' => $draft->version,
                'requestKey' => "draft:{$draft->version}:{$after}",
            ],
        );
    }

    /**
     * The address that saves something of the draft without a notice.
     *
     * @param  class-string<ChangeAutomationDraftCommand|MoveAutomationDraftCommand>  $command
     */
    private static function quietly(string $command, AutomationDraft $draft): string
    {
        return ReaderActionAddress::of($command, $draft->id, ReaderActionAddress::QUIET);
    }
}
