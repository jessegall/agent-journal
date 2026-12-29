<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Menus;

use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Policies\MachineAgentPolicy;
use Override;

/**
 * Offers another machine to the owner of the chat's current copy.
 */
#[ExtendsMenu(ChatMenu::KEY)]
final readonly class MoveMachineChatMenuExtension implements MenuExtension
{
    public function __construct(private MachineAgentPolicy $policy, private MachinesApi $machines) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $chats = TerminalChat::query()->inInbox($request->subject)->select('driver_run_id');

        $run = MachineAgent::query()->whereIn('run_id', $chats)->whereNull('ended_at')->whereNull('move')->option()
            ->filter($this->policy->update($request->actor, ?));

        foreach ($run as $source) {
            $items = $this->destinations($source, $request->actor->actorId());

            if ($items !== []) {
                $choose = MenuItemData::options('move-machine-agent', __('terminals.machines.move'), $items);

                return $menu->withGroup(MenuGroupData::items('machine-move', [$choose]));
            }
        }

        return $menu;
    }

    /**
     * The online machines that can take another copy of this driver.
     *
     * @param  MachineAgent  $source
     * @param  string  $ownerId
     * @return list<MenuItemData>
     */
    private function destinations(MachineAgent $source, string $ownerId): array
    {
        $driver = $source->startData()->driver;
        $useSavedSnapshot = ! $this->machines->findOrFailById($source->machine_id)->isOnline;

        $filters = MachineFilters::forUser($ownerId)->takingWork()->except($source->machine_id)->limit(20)
            ->withRoom();

        $machines = $this->machines->findMany($filters);

        $items = [];

        foreach ($machines as $machine) {
            if (in_array($driver, $machine->drivers, true) && $machine->room()->hasRoom()) {
                $items[] = self::choice($source, $machine, $useSavedSnapshot);
            }
        }

        return $items;
    }

    /**
     * The choice asks before leaving an offline machine's unfinished turn.
     */
    private static function choice(MachineAgent $source, MachineContract $machine, bool $useSavedSnapshot): MenuItemData
    {
        $name = $machine->name->get();

        $action = PageActionData::ofCommand($name, MoveMachineAgentCommand::class, $source->id, [
            'machine' => $name,
            'useSavedSnapshot' => $useSavedSnapshot,
        ]);

        if ($useSavedSnapshot) {
            $action = $action->withConfirm(__('terminals.machines.move_saved'))
                ->withConfirmLine(__('terminals.machines.move_saved_line'))
                ->withConfirmLabel(__('terminals.machines.move_confirm'));
        }

        return MenuItemData::fromPageActionData($action);
    }
}
