<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Terminals\Data\ConnectLineData;
use Domain\Terminals\Data\MachineRowData;
use Domain\Terminals\Events\MachineChanged;
use Domain\Terminals\Http\Requests\MachinesRequest;
use Domain\Terminals\Http\Resolvers\MachineLineResolver;
use Domain\Terminals\Http\Resolvers\MachinesResolver;
use Domain\Terminals\Http\Settings\MachinesSection;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineNetwork;
use Domain\Terminals\TerminalsDomain;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Lists machines and presents the controls for connecting and removing them.
 */
#[TypeScript]
#[PageRequest(MachinesRequest::class)]
#[Policy(Machine::class, Authorize::Create)]
#[Route('/settings/machines', MachinesSection::ROUTE, ['auth'])]
final class MachinesPage extends SettingsPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(JournalOwners::class)]
    public JournalOwners $owners;

    /**
     * @var LiveProp|list<MachineRowData>
     */
    #[DataCollectionOf(MachineRowData::class)]
    #[DataResolver(MachinesResolver::class, reloadSignals: [MachineChanged::class])]
    public LiveProp|array $machines;

    /**
     * The line that connects a machine, until it is used or expires.
     *
     * @var LiveProp|Option<ConnectLineData>
     */
    #[DataResolver(MachineLineResolver::class, reloadSignals: [MachineChanged::class])]
    public LiveProp|Option $line;

    /**
     * The request for a new connection line.
     */
    #[Computed]
    public ClosureLazy|PageActionData $connectMachine {
        get => Lazy::closure($this->connectAction(...));
    }

    /**
     * The settings and connection controls on the Machines page.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return SettingGroupData::from([
            'key' => 'machines',
            'title' => __('terminals.machines.title'),
            'line' => __('terminals.machines.line'),
            'settings' => $this->networkSettings(),
        ]);
    }

    /**
     * The address that opens the Machines section.
     */
    #[Override]
    protected function openHref(): string
    {
        return route(MachinesSection::ROUTE);
    }

    /**
     * The row list and connection controls in the Machines section.
     */
    #[Override]
    protected function sectionContent(): Option
    {
        $component = PageComponentData::ofPage(self::class, 'components/machines/Machines');

        return new Some($component);
    }

    /**
     * The button that issues a line and sends it back to this page.
     */
    private function connectAction(): PageActionData
    {
        $label = __('terminals.machines.offer');
        $address = route('machines.offer');

        return PageActionData::post($label, $address);
    }

    /**
     * The network control changes the whole journal and belongs to its owners.
     *
     * @return list<SettingData>
     */
    private function networkSettings(): array
    {
        if (! $this->owners->includes($this->current->actor())) {
            return [];
        }

        $settings = $this->settings->ofDomain(new TerminalsDomain());

        return array_values(array_filter($settings, self::isMachineNetwork(...)));
    }

    /**
     * Whether this is the setting for reaching the journal on the network.
     */
    private static function isMachineNetwork(SettingData $setting): bool
    {
        return $setting->key === MachineNetwork::SETTING;
    }
}
