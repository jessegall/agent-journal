<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\AwaitsLook;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\CleanUp\StartedAgentCleaner;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Commands\DismissAgent\DismissAgentCommand;
use Domain\Core\Agents\Commands\ForceAgentCleanUp\ForceAgentCleanUpCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Http\AgentCommandGuard;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The menu of a child agent in its chat.
 */
#[ContextMenu(self::KEY)]
final readonly class StartedAgentMenu implements LazyMenu
{
    public const string KEY = 'agents.started_agent';

    public function __construct(
        private WorkProgressReader $children,
        private StartedAgentCleaner $cleaner,
        private AgentCommandGuard $guard,
        private AgentCleaner $drivers,
    ) {}

    /**
     * The reference for the child agent's menu, shared by its lists and detail panel.
     */
    public static function reference(string $id): MenuReferenceData
    {
        return MenuReferenceData::to(self::class, $id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return Agent::findById($request->subject)->flatMap($this->menuOf(?, $request->actor));
    }

    /**
     * The actions for the current state of the child agent.
     */
    private function actionsOf(Agent $agent, WorkProgress $progress, Actor $viewer): MenuData
    {
        $actions = [PageActionData::visit(__('agents.actions.open'), route('agents.show', $agent->id))];

        if (! $agent->is_dismissed && $progress->status->isOver()) {
            $actions[] = PageActionData::ofCommand(
                __('agents.started_agent_menu.dismiss'),
                DismissAgentCommand::class,
                $agent->id,
                ['notice' => __('agents.started_agent_menu.dismissed', ['name' => $agent->name])],
            );
        }

        return MenuData::forSubject(self::KEY, $agent->id, [
            MenuGroupData::ofActions(MenuGroupData::RELATED, [
                ...$actions,
                ...$this->tasksSwitchOf($agent, $viewer),
                ...$this->cleanUpActionsOf($agent, $viewer),
            ]),
        ]);
    }

    /**
     * The item that switches whether the child agent takes new tasks. None for a child agent of the program itself,
     * which is never handed one, and for a viewer who may not change it.
     *
     * @param  Agent  $agent
     * @param  Actor  $viewer
     * @return list<PageActionData>
     */
    private function tasksSwitchOf(Agent $agent, Actor $viewer): array
    {
        $textKey = $agent->takes_new_tasks ? 'agents.actions.take_no_tasks' : 'agents.actions.take_tasks';
        $values = ['takesNewTasks' => (int) ! $agent->takes_new_tasks];
        $isAllowed = $this->guard->allows(new UpdateAgentCommand($agent->id, UpdateAgentData::new()), $viewer);

        if (! $isAllowed || $agent->native_key->isDefined()) {
            return [];
        }

        return [PageActionData::ofCommand(__($textKey), UpdateAgentCommand::class, $agent->id, $values)];
    }

    /**
     * What cleans up after the child agent, also by force, or keeps it. None for a child agent of the program itself,
     * which leaves nothing behind, and for a viewer who may not change it.
     *
     * @param  Agent  $agent
     * @param  Actor  $viewer
     * @return list<PageActionData>
     */
    private function cleanUpActionsOf(Agent $agent, Actor $viewer): array
    {
        $isAllowed = $this->guard->allows(new ForceAgentCleanUpCommand($agent->id), $viewer);

        if (! $isAllowed || $agent->native_key->isDefined()) {
            return [];
        }

        $status = $this->cleaner->statusFor($agent);

        if ($status->isFree() && $agent->is_dismissed) {
            return [];
        }

        $cleanUp = PageActionData::ofCommand(
            __('agents.started_agent_menu.clean_up'),
            CleanUpAgentCommand::class,
            $agent->id,
            ['notice' => $this->noticeOf($agent, $status)],
        );

        if ($status->isFree()) {
            return [self::keepOf($agent), $cleanUp];
        }

        $reasons = implode(' ', $status->texts());
        $asked = $this->askedAction($status, $cleanUp, $reasons);

        return [self::keepOf($agent), $asked, self::forceOf($agent, $reasons)];
    }

    /**
     * What the page says once Clean up is chosen: that it is done, or what it waits for.
     */
    private function noticeOf(Agent $agent, CleanUpStatus $status): string
    {
        $done = __('agents.started_agent_menu.cleaned_up', ['name' => $agent->name]);

        if (! $status->awaitsOnlyALook()) {
            return $done;
        }

        return $this->drivers->awaitedCopyOf($agent->actor_id)
            ->map(static fn (AwaitsLook $copy): string => $copy->waitNotice())
            ->getOrElse($done);
    }

    /**
     * Keeps the child agent and its copy once its work is over, or no longer.
     */
    private static function keepOf(Agent $agent): PageActionData
    {
        $textKey = $agent->is_kept ? 'agents.started_agent_menu.stop_keeping' : 'agents.started_agent_menu.keep';

        return PageActionData::ofCommand(
            __($textKey),
            UpdateAgentCommand::class,
            $agent->id,
            ['isKept' => (int) ! $agent->is_kept],
        );
    }

    /**
     * Cleans up whatever is lost, once the user read what that is.
     */
    private static function forceOf(Agent $agent, string $reasons): PageActionData
    {
        return PageActionData::ofCommand(
            __('agents.started_agent_menu.force_clean_up'),
            ForceAgentCleanUpCommand::class,
            $agent->id,
            ['notice' => __('agents.started_agent_menu.cleaned_up', ['name' => $agent->name])],
        )
            ->withConfirm(__('agents.started_agent_menu.force_clean_up_question', ['name' => $agent->name]))
            ->withConfirmLine($reasons)
            ->asDangerous();
    }

    /**
     * The menu of an agent that is a child agent.
     *
     * @param  Agent  $agent
     * @param  Actor  $viewer
     * @return Option<MenuData>
     */
    private function menuOf(Agent $agent, Actor $viewer): Option
    {
        $progress = $this->children->progressOf(new Collection([$agent]));

        return Option::fromArraysValue($progress, $agent->id)
            ->map($this->actionsOf($agent, ?, $viewer));
    }

    /**
     * The action, switched off with its reasons when needed.
     */
    private function askedAction(CleanUpStatus $status, PageActionData $cleanUp, string $reasons): PageActionData
    {
        if ($status->awaitsOnlyALook()) {
            return $cleanUp;
        }

        return $cleanUp->withDisabledReason($reasons);
    }
}
