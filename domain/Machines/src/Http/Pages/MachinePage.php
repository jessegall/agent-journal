<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Health\AgentActivityData;
use App\Http\Data\PageLinkData;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Machines\Data\MachineAllowedData;
use Domain\Machines\Data\MachineLinesData;
use Domain\Machines\Data\MachineNameData;
use Domain\Machines\Data\MachinePresenceData;
use Domain\Machines\Data\MachineRightsData;
use Domain\Machines\Data\MachineRoomLineData;
use Domain\Machines\Events\MachineLineEvent;
use Domain\Machines\Events\MachineListEvent;
use Domain\Machines\Events\MachinePresenceEvent;
use Domain\Machines\Events\MachineRightsEvent;
use Domain\Machines\Events\MachineRoomEvent;
use Domain\Machines\Events\MachineServiceEvent;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Http\Resolvers\MachineActivityResolver;
use Domain\Machines\Http\Resolvers\MachineAllowedResolver;
use Domain\Machines\Http\Resolvers\MachineLinesResolver;
use Domain\Machines\Http\Resolvers\MachineNameResolver;
use Domain\Machines\Http\Resolvers\MachinePresenceResolver;
use Domain\Machines\Http\Resolvers\MachineRightsResolver;
use Domain\Machines\Http\Resolvers\MachineRoomResolver;
use Domain\Machines\Http\Settings\MachinesSection;
use Domain\Machines\Models\Machine;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One machine of the user: what it may do, whether it is up and the lines that wait for it.
 */
#[TypeScript]
#[PageRequest(MachineShowRequest::class)]
#[Policy(Machine::class, Authorize::Create)]
#[Route('/settings/machines/{machine}', 'settings.machines.show', ['auth'])]
final class MachinePage extends SettingsPageLayout
{
    #[DataResolver(MachineNameResolver::class, reloadSignals: [MachineListEvent::class])]
    public LiveProp|MachineNameData $name;

    #[DataResolver(MachineRightsResolver::class, reloadSignals: [MachineRightsEvent::class])]
    public LiveProp|MachineRightsData $rights;

    #[DataResolver(MachinePresenceResolver::class, reloadSignals: [
        MachinePresenceEvent::class,
        MachineServiceEvent::class,
    ])]
    public LiveProp|MachinePresenceData $presence;

    #[DataResolver(MachineLinesResolver::class, reloadSignals: [MachineLineEvent::class])]
    public LiveProp|MachineLinesData $lines;

    #[DataResolver(MachineRoomResolver::class)]
    public LiveProp|MachineRoomLineData $room;

    #[DataResolver(MachineAllowedResolver::class, reloadSignals: [MachineRoomEvent::class])]
    public LiveProp|MachineAllowedData $allowed;

    /**
     * What each agent does on this machine.
     *
     * @phpstan-var ScrollProp<AgentActivityData>|AgentActivityData
     */
    #[DataResolver(MachineActivityResolver::class)]
    public ScrollProp|AgentActivityData $agentActivity;

    /**
     * The section without a title, as the machine shows its own, with the way back to the list.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return SettingGroupData::from([
            'key' => 'machines',
            'title' => __('machines.title'),
            'settings' => [],
            'back' => PageLinkData::of(__('machines.title'), $this->openHref(), false),
            'isHeadless' => true,
        ]);
    }

    /**
     * The link of the list, which the sidebar marks.
     */
    #[Override]
    protected function openHref(): string
    {
        return route(MachinesSection::ROUTE);
    }

    /**
     * The machine.
     */
    #[Override]
    protected function sectionContent(): Option
    {
        $component = PageComponentData::ofPage(self::class, 'components/machines/Machine');

        return new Some($component);
    }
}
