<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Commands\DeleteTerminalChat\DeleteTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Adds Run without terminal to the menu of an agent that runs in a terminal, greyed out while that terminal is open.
 */
final readonly class TerminalAgentMenuExtension implements MenuExtension
{
    /**
     * The group.
     */
    private const string GROUP = 'terminals.run';

    public function __construct(private RecordTypeRegistry $types, private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $chat = RecordReference::findInText($request->subject)
            ->filter($this->isAgent(...))
            ->flatMap($this->agentOf(...))
            ->flatMap(self::chatOf(...));

        foreach ($chat as $terminalChat) {
            $runWithout = self::itemOf($terminalChat);

            return $menu->withGroup(MenuGroupData::items(self::GROUP, [$runWithout]));
        }

        return $menu;
    }

    /**
     * Whether the record is an agent.
     */
    private function isAgent(RecordReference $record): bool
    {
        return $this->types->findClassOf($record->type)->isSameAs(Option::fromValue(Agent::class));
    }

    /**
     * The agent of the record.
     *
     * @param  RecordReference  $record
     * @return Option<AgentContract>
     */
    private function agentOf(RecordReference $record): Option
    {
        return $this->agents->find($record->id);
    }

    /**
     * The terminal chat of the agent; none for an agent in the journal's containers.
     *
     * @param  AgentContract  $agent
     * @return Option<TerminalChat>
     */
    private static function chatOf(AgentContract $agent): Option
    {
        return TerminalChat::query()->forAgent($agent->actorId)->option();
    }

    /**
     * Run without terminal, after a question.
     */
    private static function itemOf(TerminalChat $chat): MenuItemData
    {
        $action = PageActionData::ofCommand(
            __('terminals.run_without.label'),
            DeleteTerminalChatCommand::class,
            $chat->id,
        )
            ->withConfirm(__('terminals.run_without.question'));

        $item = MenuItemData::fromPageActionData($action);

        if ($chat->isOpen()) {
            return $item->withDisabledReason(__('terminals.run_without.still_open'));
        }

        return $item;
    }
}
