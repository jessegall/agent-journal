<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\CleanUp\SubagentCleaner;
use Domain\Core\Agents\Commands\CleanUpSubagent\CleanUpSubagentCommand;
use Domain\Core\Agents\Commands\DismissSubagent\DismissSubagentCommand;
use Domain\Core\Agents\Commands\ForceSubagentCleanUp\ForceSubagentCleanUpCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Http\AgentCommandGuard;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The menu of a subagent in its chat.
 */
#[ContextMenu(self::KEY)]
final readonly class SubagentMenu implements LazyMenu
{
    public const string KEY = 'agents.subagent';

    public function __construct(
        private SubagentProgressReader $subagents,
        private SubagentCleaner $cleaner,
        private AgentCommandGuard $guard,
    ) {}

    /**
     * The reference for the subagent's menu, shared by its lists and detail panel.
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
        return Agent::findById($request->subject)->flatMap(
            fn (Agent $agent): Option => $this->menuOf($agent, $request->actor),
        );
    }

    /**
     * The actions for the current state of the subagent.
     */
    private function actionsOf(Agent $agent, SubagentProgress $progress, Actor $viewer): MenuData
    {
        $actions = [PageActionData::visit(__('agents.actions.open'), route('agents.show', $agent->id))];

        if (! $agent->is_dismissed && $progress->status->isOver()) {
            $actions[] = PageActionData::ofCommand(
                __('agents.subagent_menu.dismiss'),
                DismissSubagentCommand::class,
                $agent->id,
                ['notice' => __('agents.subagent_menu.dismissed', ['name' => $agent->name])],
            );
        }

        return MenuData::forSubject(self::KEY, $agent->id, [
            MenuGroupData::ofActions(MenuGroupData::RELATED, [
                ...$actions,
                ...$this->cleanUpActionsOf($agent, $viewer),
            ]),
        ]);
    }

    /**
     * What cleans up after the subagent, or keeps it. The clean-up says what keeps the subagent, and a user can have it
     * done by force. A subagent of the program itself leaves nothing behind. Only who may change a subagent reads what it
     * left.
     *
     * @param  Agent  $agent
     * @param  Actor  $viewer
     * @return list<PageActionData>
     */
    private function cleanUpActionsOf(Agent $agent, Actor $viewer): array
    {
        $isAllowed = $this->guard->allows(new ForceSubagentCleanUpCommand($agent->id), $viewer);

        if (! $isAllowed || $agent->native_key->isDefined()) {
            return [];
        }

        $status = $this->cleaner->statusFor($agent);

        if ($status->isFree() && $agent->is_dismissed) {
            return [];
        }

        $cleanUp = PageActionData::ofCommand(
            __('agents.subagent_menu.clean_up'),
            CleanUpSubagentCommand::class,
            $agent->id,
            ['notice' => __('agents.subagent_menu.cleaned_up', ['name' => $agent->name])],
        );

        if ($status->isFree()) {
            return [self::keepOf($agent), $cleanUp];
        }

        $reasons = implode(' ', $status->texts());

        return [self::keepOf($agent), $cleanUp->withDisabledReason($reasons), self::forceOf($agent, $reasons)];
    }

    /**
     * Keeps the subagent and its copy once its work is over, or no longer.
     */
    private static function keepOf(Agent $agent): PageActionData
    {
        $textKey = $agent->is_kept ? 'agents.subagent_menu.stop_keeping' : 'agents.subagent_menu.keep';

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
            __('agents.subagent_menu.force_clean_up'),
            ForceSubagentCleanUpCommand::class,
            $agent->id,
            ['notice' => __('agents.subagent_menu.cleaned_up', ['name' => $agent->name])],
        )
            ->withConfirm(__('agents.subagent_menu.force_clean_up_question', ['name' => $agent->name]))
            ->withConfirmLine($reasons)
            ->asDangerous();
    }

    /**
     * The menu of an agent that is a subagent.
     *
     * @param  Agent  $agent
     * @param  Actor  $viewer
     * @return Option<MenuData>
     */
    private function menuOf(Agent $agent, Actor $viewer): Option
    {
        $progress = $this->subagents->progressOf(new Collection([$agent]));

        return Option::fromArraysValue($progress, $agent->id)
            ->map(fn (SubagentProgress $found): MenuData => $this->actionsOf($agent, $found, $viewer));
    }
}
