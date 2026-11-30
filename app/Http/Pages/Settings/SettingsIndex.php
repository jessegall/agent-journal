<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Actors\Contracts\CurrentActor;
use App\Connections\ConnectedProjects;
use App\Connections\ConnectionCursors;
use App\Connections\ConnectionsOwnerCheck;
use App\Connections\Exceptions\ServerOriginInvalid;
use App\Connections\Integrations\CallbackIngress;
use App\Connections\Integrations\CallbackTunnel;
use App\Connections\Values\RepositoryQuery;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\Settings\SettingsGroup;
use App\Http\Components\Settings\SettingsRow;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Connections\ConnectedProjectsGroup;
use App\Http\Pages\Page;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\CoreSettings;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\StringChoiceConstraintsData;
use App\Settings\Data\StringChoiceOptionData;
use App\Settings\Data\StringChoiceValueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Enums\ActionMethod;
use App\Settings\Enums\GroupAvailability;
use App\Settings\Enums\SettingSource;
use App\Settings\Enums\SettingType;
use App\Settings\SettingRegistry;
use App\Settings\SettingsValues;
use App\Web\Enums\ReaderWidth;

/**
 * The settings of every owner: one section per declared group, General and Connected projects first, then each
 * domain's, each with its switch beside its heading. Settings save as they change, and Reset takes a group's changed
 * ones back to their defaults, refused when the group changed meanwhile.
 */
final readonly class SettingsIndex extends Page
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

    public function __construct(
        private SettingsCatalogue $catalogue,
        private CurrentActor $actors,
        private ConnectionsOwnerCheck $connections,
        private CoreSettings $core,
        private ConnectedProjects $projects,
        private CallbackTunnel $tunnel,
        private CallbackIngress $ingress,
        private ConnectedProjectsGroup $connectedProjects,
    ) {}

    /**
     * Settings as a list and a page (Home v6 step 42): each group a row, On or Off for a switched one, and the chosen
     * group's settings in the reader, its switch at its top.
     *
     * @param  string  $chosen  the key of the group to read, or '' for the first
     * @param  bool  $isFromIntegrations  whether the Integrations warning sent the owner here, so the page leads back
     */
    public function layout(ConnectionCursors $cursors, string $chosen, bool $isFromIntegrations): LayoutTree
    {
        $groups = [];

        foreach ($this->catalogue->everyOwner() as $owner) {
            foreach ($owner->groups as $group) {
                $groups[] = [
                    $this->rank($owner, $group),
                    $owner,
                    $group,
                ];
            }
        }

        usort($groups, fn (array $first, array $second) => $first[0] <=> $second[0]);
        $chosenKey = $chosen === '' && $groups !== [] ? $groups[0][2]->identity->key : $chosen;
        $reader = array_values(array_filter($groups, fn (array $ranked) => $ranked[2]->identity->key === $chosenKey));

        return ListPage::build()
            ->title('Settings')
            ->rows($groups, fn (array $ranked) => $this->rowOfGroup($ranked[2], $chosenKey))
            ->empty(
                EmptyListState::build()
                    ->title('No settings')
                    ->detail('Nothing this journal runs declares a setting.')
                    ->icon('settings')
                    ->actions([])
                    ->fillsPage(true)
                    ->finish(),
            )
            ->withReaderWidth(ReaderWidth::Settings)
            ->withReader(
                LayoutBackData::build()->href(route('settings.settings', [], false))->label('Settings')->finish(),
                ...($isFromIntegrations ? [$this->backToIntegrations()] : []),
                ...array_map(fn (array $ranked) => $this->sectionOf($ranked[1], $ranked[2], $cursors)->part(), $reader),
            )
            ->finish();
    }

    /**
     * Where the tunnel stands in the list: the address services return to and the gateway that opens it, or that none
     * is set up, so services cannot connect.
     */
    private function tunnelState(): string
    {
        $address = $this->tunnel->origin();

        if ($address === '') {
            return 'Not set up: services cannot connect';
        }

        if ($this->tunnel->gateway() === '') {
            return "Fixed address {$address}";
        }

        return "Through a gateway at {$address}";
    }

    /**
     * The tunnel's state, and with a gateway Start or Stop as the gateway is down or up; any other group has none.
     *
     * @param  array<string, string|int>  $fixed  the group's owner, key and the revision the page read
     * @return list<SettingsRow>
     */
    private function tunnelRowsOf(SettingGroupData $group, array $fixed): array
    {
        if ($group->identity->key !== $this->core->tunnel->key) {
            return [];
        }

        $state = SettingsRow::build()->key('tunnel-state')->label('State')->value($this->tunnelState())->finish();

        if ($this->tunnel->gateway() === '') {
            return [$state];
        }

        $isRunning = $this->ingress->isGatewayRunning();
        $route = $isRunning ? 'settings.tunnel-stop' : 'settings.tunnel-start';

        $form = LayoutForm::build()
            ->key('tunnel-action')
            ->form(LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route($route, [], false))
                ->fixed($fixed)
                ->finish())
            ->style(FormStyle::Inline)
            ->children(
                LayoutAction::build()
                    ->key('tunnel-action-send')
                    ->label($isRunning ? 'Stop the tunnel' : 'Start the tunnel')
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->finish(),
            )
            ->finish();

        return [
            $state,
            SettingsRow::build()
                ->key('tunnel-gateway')
                ->label($isRunning ? 'Up' : 'Down')
                ->help($isRunning ? 'The gateway is open; services can return here.' : 'The gateway opens on Start, or when a Connect needs it.')
                ->control($form)
                ->finish(),
        ];
    }

    private function backToIntegrations(): Component
    {
        return LayoutAction::build()
            ->key('back-to-integrations')
            ->label('Back to Integrations')
            ->action(LayoutActionData::build()->href(route('connections.integrations', [], false))->finish())
            ->style(ActionStyle::Ghost)
            ->finish();
    }

    /**
     * A group in the list: its name, what it is for, and On or Off when it has a switch.
     */
    private function rowOfGroup(SettingGroupData $group, string $chosenKey): LayoutRowData
    {
        $row = LayoutRowData::build()
            ->key($group->identity->key)
            ->label($group->label)
            ->detail($group->identity->key === $this->core->tunnel->key ? $this->tunnelState() : ($group->description ?? ''))
            ->query(['section' => $group->identity->key])
            ->isCurrent($group->identity->key === $chosenKey);

        if ($this->isSwitched($group)) {
            $row = $row->trailing([
                LayoutText::build()
                    ->asBadge()
                    ->key('state')
                    ->text($this->isOn($group) ? 'On' : 'Off')
                    ->tone($this->isOn($group) ? BadgeTone::Good : BadgeTone::Quiet)
                    ->finish(),
            ]);
        }

        return $row->finish();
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

        return 2 * ($position === false ? count(self::ORDER) : $position) + ($this->isSwitched($group) ? 0 : 1);
    }

    private function sectionOf(
        SettingsCatalogueData $owner,
        SettingGroupData $group,
        ConnectionCursors $cursors,
    ): SettingsGroup {
        $fixed = [
            'owner' => $owner->owner,
            'group' => $group->identity->key,
            'revision' => $owner->revision,
        ];

        $isConnections = $owner->owner === SettingRegistry::CORE
            && $group->identity->key === $this->core->connectedProjects->key;

        $rows = $isConnections ? $this->withoutSwitch($group->settings) : $group->settings;

        // Whether the tunnel is kept open is what Start and Stop change, so it is drawn as those, not as a row.
        $rows = array_values(array_filter(
            $rows,
            fn (SettingData $setting) => $setting->identity->key !== $this->core->tunnelKeptOpen->key,
        ));

        $section = SettingsGroup::build()
            ->key($group->identity->key)
            ->title($group->label)
            ->help($group->description)
            ->finish()
            ->withRows(...$this->rowsOf($rows, $isConnections, $cursors), ...$this->tunnelRowsOf($group, $fixed));

        $section = match (true) {
            $isConnections => $section->switchedBy(
                $this->saving($fixed),
                LayoutFieldData::build()
                    ->name($this->core->remoteProjects->key)
                    ->value($this->switchTextOf($group->settings))
                    ->finish(),
            ),
            $this->isSwitched($group) => $section->switchedBy(
                LayoutFormData::build()
                    ->method(ActionMethod::Post)
                    ->href(route('settings.switch', [], false))
                    ->fixed($fixed)
                    ->finish(),
                LayoutFieldData::build()->name('enabled')->value($this->isOn($group) ? '1' : '0')->finish(),
            ),
            default => $section,
        };

        $section = array_any($rows, SettingsValues::isEditable(...))
            ? $section->savingTo($this->saving($fixed))
            : $section;

        if (array_any($rows, fn (SettingData $setting) => $setting->source === SettingSource::Override)) {
            return $section->resettableBy(LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route('settings.reset', [], false))
                ->fixed($fixed)
                ->confirmed("{$group->label} settings reset")
                ->finish());
        }

        return $section;
    }

    /**
     * The Connected projects settings without the remote projects setting, which is drawn as the section's switch.
     *
     * @param  list<SettingData>  $settings
     * @return list<SettingData>
     */
    private function withoutSwitch(array $settings): array
    {
        $remoteProjects = $this->core->remoteProjects->key;

        return array_values(array_filter(
            $settings,
            fn (SettingData $setting) => $setting->identity->key !== $remoteProjects,
        ));
    }

    /**
     * A row for each setting, and for Connected projects the connect line and the connected projects after them.
     *
     * @param  list<SettingData>  $settings
     * @return list<SettingsRow>
     */
    private function rowsOf(array $settings, bool $isConnections, ConnectionCursors $cursors): array
    {
        $rows = array_map(fn (SettingData $setting) => $this->rowOf($setting), $settings);

        if (! $isConnections) {
            return $rows;
        }

        return [
            ...$rows,
            ...$this->connectionRows($cursors),
        ];
    }

    /**
     * @param  array<string, string|int>  $fixed
     */
    private function saving(array $fixed): LayoutFormData
    {
        return LayoutFormData::build()
            ->method(ActionMethod::Post)
            ->href(route('settings.save', [], false))
            ->fixed($fixed)
            ->finish();
    }

    /**
     * The connect line and the connected projects, for the owner, drawn in the section as the connection window shows
     * them; a journal whose own address is not set right says so in the row, and the rest of Settings still shows.
     *
     * @return list<SettingsRow>
     */
    private function connectionRows(ConnectionCursors $cursors): array
    {
        if (! $this->connections->allows($this->actors->actor())) {
            return [];
        }

        try {
            $connections = $this->projects->read($cursors, RepositoryQuery::none());
        } catch (ServerOriginInvalid $invalid) {
            return [SettingsRow::build()
                ->key('projects')
                ->label('Connected projects')
                ->value($invalid->getMessage())
                ->finish()->inBlock()];
        }

        return [$this->connectedProjects->rowOf($connections)];
    }

    /**
     * @param  list<SettingData>  $settings
     */
    private function switchTextOf(array $settings): string
    {
        foreach ($settings as $setting) {
            if ($setting->identity->key === $this->core->remoteProjects->key) {
                return SettingsValues::textOf($setting) ?? '0';
            }
        }

        return '0';
    }

    private function isSwitched(SettingGroupData $group): bool
    {
        return $group->availability instanceof ToggleGroupAvailabilityData;
    }

    private function isOn(SettingGroupData $group): bool
    {
        return $group->availability instanceof ToggleGroupAvailabilityData
            && $group->availability->state === GroupAvailability::Enabled;
    }

    private function rowOf(SettingData $setting): SettingsRow
    {
        $key = $setting->identity->key;
        $text = SettingsValues::textOf($setting);

        if ($text === null || ! SettingsValues::isEditable($setting)) {
            return SettingsRow::build()
                ->key($key)
                ->label($setting->label)
                ->value($text ?? 'Not shown')
                ->help($setting->description)
                ->finish()->inBlock();
        }

        $row = match (true) {
            $setting->default instanceof StringChoiceValueData => SettingsRow::build()
                ->key($key)
                ->label($setting->label)
                ->help($setting->description)
                ->field(
                    LayoutFieldData::build()
                        ->name($key)
                        ->value($text)
                        ->clears([])
                        ->options($this->optionsOf($setting))
                        ->finish(),
                    FieldStyle::Choice,
                )
                ->finish(),
            $setting->type === SettingType::Boolean => SettingsRow::build()
                ->key($key)
                ->label($setting->label)
                ->help($setting->description)
                ->field(LayoutFieldData::build()->name($key)->value($text)->finish(), FieldStyle::Toggle)
                ->finish(),
            default => SettingsRow::build()
                ->key($key)
                ->label($setting->label)
                ->help($setting->description)
                ->field(LayoutFieldData::build()->name($key)->value($text)->finish(), FieldStyle::Text)
                ->finish(),
        };

        if ($setting->source === SettingSource::Override) {
            return $row->changed();
        }

        return $row;
    }

    /**
     * @return list<string>
     */
    private function optionsOf(SettingData $setting): array
    {
        $constraints = $setting->constraints;

        if ($constraints instanceof StringChoiceConstraintsData) {
            return array_map(fn (StringChoiceOptionData $option) => $option->optionKey, $constraints->options);
        }

        return [];
    }
}
