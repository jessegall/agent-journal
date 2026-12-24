<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\Commands\DismissSubagent\DismissSubagentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\SubagentProgress;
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

    public function __construct(private SubagentProgressReader $subagents) {}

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
        return Agent::findById($request->subject)->flatMap($this->menuOf(...));
    }

    /**
     * The actions for the current state of the subagent.
     */
    public static function ofSubagent(AgentContract $agent, SubagentProgress $progress): MenuData
    {
        $actions = [PageActionData::visit(__('agents.actions.open'), route('agents.show', $agent->id))];

        if (! $agent->isDismissed && $progress->status->isOver()) {
            $actions[] = PageActionData::ofCommand(
                __('agents.subagent_menu.dismiss'),
                DismissSubagentCommand::class,
                $agent->id,
                ['notice' => __('agents.subagent_menu.dismissed', ['name' => $agent->name])],
            );
        }

        return MenuData::forSubject(self::KEY, $agent->id, [
            MenuGroupData::ofActions(MenuGroupData::RELATED, $actions),
        ]);
    }

    /**
     * The menu of an agent that is a subagent.
     *
     * @param  Agent  $agent
     * @return Option<MenuData>
     */
    private function menuOf(Agent $agent): Option
    {
        $progress = $this->subagents->progressOf(new Collection([$agent]));

        return Option::fromArraysValue($progress, $agent->id)
            ->map(static fn (SubagentProgress $found): MenuData => self::ofSubagent($agent->asResource(), $found));
    }
}
