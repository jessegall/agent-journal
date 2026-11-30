<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use App\Actors\Contracts\CurrentActor;
use App\Connections\ConnectedProjects;
use App\Connections\ConnectionsOwnerCheck;
use App\Connections\Exceptions\ServerOriginInvalid;
use App\Connections\Integrations\CallbackIngress;
use App\Connections\Integrations\CallbackTunnel;
use App\Connections\Values\RepositoryQuery;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Models\Records\SettingsRecord;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\CoreSettings;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Enums\GroupAvailability;
use App\Settings\SettingRegistry;
use App\Sharing\Support\ShareGatewayRegistry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Settings page: every owner's settings as groups in the order the page lists them, the group asked for, where the
 * tunnel stands, and for the owner the connected projects.
 */
#[TypeScript]
final class SettingsPage extends Data
{
    private const array ORDER = [
        'general',
        'tunnel',
        'connected_projects',
        'tasks',
        'plans',
        'documents',
        'sequences',
        'memory',
        'reminders',
        'helpers',
    ];

    private const string DOMAIN_SWITCH = 'domain_';

    /** The key of the group asked for, or '' for the first. */
    public readonly string $section;

    /** Integrations' address when its warning sent the owner here, so the page leads back; none otherwise. */
    public readonly string|null $integrationsUrl;

    public readonly bool $isSetupRequired;

    /** @var list<SettingsGroupView> */
    #[DataCollectionOf(SettingsGroupView::class)]
    public readonly Lazy|array $groups;

    public readonly Lazy|TunnelView|null $tunnel;

    /** None for a caller who may not manage connections. */
    public readonly Lazy|ConnectionsView|null $connections;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SettingsCatalogue::class)]
        public readonly SettingsCatalogue $catalogue,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, FromContainer(CallbackTunnel::class)]
        public readonly CallbackTunnel $callbackTunnel,
        #[Hidden, FromContainer(CallbackIngress::class)]
        public readonly CallbackIngress $ingress,
        #[Hidden, FromContainer(ShareGatewayRegistry::class)]
        public readonly ShareGatewayRegistry $gateways,
        #[Hidden, FromContainer(ConnectedProjects::class)]
        public readonly ConnectedProjects $projects,
        #[Hidden, FromContainer(ConnectionsOwnerCheck::class)]
        public readonly ConnectionsOwnerCheck $connectionsCheck,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(ConnectProjectRequest::class)]
        public readonly ConnectProjectRequest $request,
    ) {
        $this->section = $this->request->string('section')->toString();
        $this->integrationsUrl = $this->request->string('back')->toString() === 'integrations'
            ? route('connections.integrations', [], false)
            : null;
        $this->isSetupRequired = ! SettingsRecord::isStorageReady();
        $this->groups = Lazy::closure(fn () => $this->resolveGroups());
        $this->tunnel = Lazy::closure(fn () => $this->resolveTunnel());
        $this->connections = Lazy::closure(fn () => $this->resolveConnections());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<SettingsGroupView>
     */
    private function resolveGroups(): array
    {
        if ($this->isSetupRequired) {
            return [];
        }

        $ranked = [];

        foreach ($this->catalogue->everyOwner() as $owner) {
            foreach ($owner->groups as $group) {
                $ranked[] = [$this->rank($owner, $group), $this->viewOf($owner, $group)];
            }
        }

        usort($ranked, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_column($ranked, 1);
    }

    private function resolveTunnel(): TunnelView|null
    {
        if ($this->isSetupRequired) {
            return null;
        }

        $hasGateway = $this->callbackTunnel->gateway() !== '';

        return new TunnelView(
            $this->callbackTunnel->origin(),
            $hasGateway,
            $hasGateway && $this->ingress->isGatewayRunning(),
            $this->gateways->keys(),
        );
    }

    private function resolveConnections(): ConnectionsView|null
    {
        if ($this->isSetupRequired || ! $this->connectionsCheck->allows($this->actors->actor())) {
            return null;
        }

        try {
            return new ConnectionsView($this->projects->read($this->request->cursors(), RepositoryQuery::none()), null);
        } catch (ServerOriginInvalid $invalid) {
            return new ConnectionsView(null, $invalid->getMessage());
        }
    }

    // ----------[ Internals ]----------

    private function viewOf(SettingsCatalogueData $owner, SettingGroupData $group): SettingsGroupView
    {
        $key = $group->identity->key;
        $isConnections = $owner->owner === SettingRegistry::CORE && $key === $this->core->connectedProjects->key;
        $hidden = [$this->core->tunnelKeptOpen->key, ...($isConnections ? [$this->core->remoteProjects->key] : [])];
        $shown = array_values(array_filter(
            $group->settings,
            fn (SettingData $setting) => ! in_array($setting->identity->key, $hidden, true),
        ));
        $availability = $group->availability;

        return new SettingsGroupView(
            owner: $owner->owner,
            revision: $owner->revision,
            key: $key,
            label: $group->label,
            description: $group->description,
            isSwitched: $isConnections || $availability instanceof ToggleGroupAvailabilityData,
            isOn: $isConnections
                ? $this->remoteProjectsText($group) === '1'
                : $availability instanceof ToggleGroupAvailabilityData && $availability->state === GroupAvailability::Enabled,
            isConnections: $isConnections,
            isTunnel: $key === $this->core->tunnel->key,
            switchKey: $isConnections ? $this->core->remoteProjects->key : null,
            rows: array_map(SettingRowView::fromSetting(...), $shown),
        );
    }

    private function remoteProjectsText(SettingGroupData $group): string
    {
        foreach ($group->settings as $setting) {
            if ($setting->identity->key === $this->core->remoteProjects->key) {
                return SettingRowView::fromSetting($setting)->text ?? '0';
            }
        }

        return '0';
    }

    /**
     * Where a group reads in the order: a Core group by its own key, a domain's switch by its domain's name and any
     * other group by its owner, so a domain's own settings follow its switch.
     */
    private function rank(SettingsCatalogueData $owner, SettingGroupData $group): int
    {
        $key = $group->identity->key;

        $subject = match (true) {
            $owner->owner !== SettingRegistry::CORE => strtolower($owner->owner),
            str_starts_with($key, self::DOMAIN_SWITCH) => substr($key, strlen(self::DOMAIN_SWITCH)),
            default => $key,
        };

        $position = array_search($subject, self::ORDER, true);
        $isSwitched = $group->availability instanceof ToggleGroupAvailabilityData;

        return 2 * ($position === false ? count(self::ORDER) : $position) + ($isSwitched ? 0 : 1);
    }
}
