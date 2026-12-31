<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Data\MachineLinesData;
use Domain\Machines\Data\MachineNoticeData;
use Domain\Machines\Data\MachinePresenceData;
use Domain\Machines\Data\MachineRoomLineData;
use Domain\Machines\Data\MachineRowData;
use Domain\Machines\Events\MachineLineEvent;
use Domain\Machines\Events\MachineListEvent;
use Domain\Machines\Events\MachinePresenceEvent;
use Domain\Machines\Events\MachineServiceEvent;
use Domain\Machines\Http\Requests\MachinesRequest;
use Domain\Machines\Http\Resolvers\MachinePresencesResolver;
use Domain\Machines\Http\Resolvers\MachineRoomsResolver;
use Domain\Machines\Http\Resolvers\MachinesResolver;
use Domain\Machines\Http\Resolvers\NewMachineLinesResolver;
use Domain\Machines\Http\Resolvers\RemovedMachinesResolver;
use Domain\Machines\Http\Resolvers\ServiceNoticeResolver;
use Domain\Machines\Http\Settings\MachinesSection;
use Domain\Machines\MachinesDomain;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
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

    #[Hidden, FromContainer(MachinesRequest::class)]
    public MachinesRequest $request;

    #[Hidden, FromContainer(ConnectDoors::class)]
    public ConnectDoors $doors;

    #[Hidden, FromContainer(MachineNetwork::class)]
    public MachineNetwork $network;

    /**
     * @var LiveProp|list<MachineRowData>
     */
    #[DataCollectionOf(MachineRowData::class)]
    #[DataResolver(MachinesResolver::class, reloadSignals: [MachineListEvent::class])]
    public LiveProp|array $machines;

    /**
     * What is up of each machine.
     *
     * @var LiveProp|list<MachinePresenceData>
     */
    #[DataCollectionOf(MachinePresenceData::class)]
    #[DataResolver(MachinePresencesResolver::class, reloadSignals: [
        MachinePresenceEvent::class,
        MachineServiceEvent::class,
    ])]
    public LiveProp|array $presences;

    /**
     * The agents and free memory of each machine.
     *
     * @var LiveProp|list<MachineRoomLineData>
     */
    #[DataResolver(MachineRoomsResolver::class)]
    #[DataCollectionOf(MachineRoomLineData::class)]
    public LiveProp|array $rooms;

    /**
     * That the connection service is down.
     *
     * @var LiveProp|Option<MachineNoticeData>
     */
    #[DataResolver(ServiceNoticeResolver::class, reloadSignals: [MachineServiceEvent::class])]
    public LiveProp|Option $serviceNotice;

    /**
     * The lines that wait for a new machine, and the request that answered one.
     */
    #[DataResolver(NewMachineLinesResolver::class, reloadSignals: [MachineLineEvent::class])]
    public LiveProp|MachineLinesData $lines;

    /**
     * The machines removed while off.
     *
     * @var LiveProp|list<string>
     */
    #[DataResolver(RemovedMachinesResolver::class, reloadSignals: [MachineListEvent::class])]
    public LiveProp|array $removed;

    /**
     * The warning for a journal opened by its name on the own network, whose certificate a browser does not know.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $browserWarning {
        get => DataResolver::lazyReadOf($this->warningOf(...));
    }

    /**
     * The request for a line that lets a new machine run processes.
     */
    #[Computed]
    public ClosureLazy|PageActionData $connectMachine {
        get => Lazy::closure($this->connectAction(...));
    }

    /**
     * The request for a line that lets a new machine host agents.
     */
    #[Computed]
    public ClosureLazy|PageActionData $connectHosting {
        get => Lazy::closure($this->hostingAction(...));
    }

    /**
     * The settings and connection controls on the Machines page.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return SettingGroupData::from([
            'key' => 'machines',
            'title' => __('machines.title'),
            'line' => __('machines.line'),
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
     * The button that issues a line for Runs processes.
     */
    private function connectAction(): PageActionData
    {
        $label = __('machines.offer');
        $address = ReaderActionAddress::withoutRecord(OfferProcessLineCommand::class);

        return PageActionData::post($label, $address);
    }

    /**
     * The button that issues a line for Hosts agents.
     */
    private function hostingAction(): PageActionData
    {
        $label = __('machines.hosts_agents');
        $address = route('machines.offer', absolute: false);

        return PageActionData::post($label, $address);
    }

    /**
     * The warning, only where the page is read at the local name.
     *
     * @return Option<string>
     */
    private function warningOf(): Option
    {
        return Option::when(
            str_ends_with($this->request->getHost(), '.local'),
            static fn (): string => __('machines.browser_warned'),
        );
    }

    /**
     * The controls of who may reach the journal, which belong to its owners; Internet only with an https address.
     *
     * @return list<SettingData>
     */
    private function networkSettings(): array
    {
        if (! $this->owners->includes($this->current->actor())) {
            return [];
        }

        $settings = $this->settings->ofDomain(new MachinesDomain());

        $doors = array_filter($settings, $this->isDoorSetting(...));

        return array_values(array_map($this->withWhatHoldsIt(...), $doors));
    }

    /**
     * The setting, which says so when Docker keeps its door closed.
     */
    private function withWhatHoldsIt(SettingData $setting): SettingData
    {
        if ($setting->key !== MachineNetwork::SETTING || ! $this->network->isHeldByDocker()) {
            return $setting;
        }

        return $setting->withDescription(__('machines.network_needs_docker'));
    }

    /**
     * Whether this is a setting of a door a machine may come through.
     */
    private function isDoorSetting(SettingData $setting): bool
    {
        if ($setting->key === MachineNetwork::SETTING) {
            return true;
        }

        return $setting->key === ConnectDoors::INTERNET && $this->doors->hasSecureAddress();
    }
}
