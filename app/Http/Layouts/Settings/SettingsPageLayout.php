<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Settings;
use App\Http\Data\PageComponentData;
use App\Http\Data\SectionLinkData;
use App\Http\Data\SectionLinkGroupData;
use App\Http\Enums\LinkNoteTone;
use App\Http\Pages\PageObject;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Override;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one section of the settings: a link to every section beside it, and the open section's settings
 * with their labels, values and defaults, with the panels any domain adds to the settings as child screens beside them.
 */
abstract class SettingsPageLayout extends PageObject
{
    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(Settings::class)]
    public Settings $settings;

    #[Computed]
    public string $title {
        get => __('core.pages.settings.title');
    }

    /**
     * The open section: its title, its line and its settings.
     */
    #[Computed]
    public ClosureLazy|SettingGroupData $section {
        get => Lazy::closure($this->sectionData(...));
    }

    /**
     * The links to every section in labelled groups, the open one marked, and to the setups.
     *
     * @var list<SectionLinkGroupData>
     */
    #[Computed, DataCollectionOf(SectionLinkGroupData::class)]
    public ClosureLazy|array $sectionGroups {
        get => Lazy::closure($this->sectionGroupsOf(...));
    }

    /**
     * What the open section shows above its settings; none for a section with only its settings.
     */
    #[Computed]
    public PageComponentData|null $sectionComponent {
        get => $this->sectionContent()->getOrElse(null);
    }

    /**
     * The word on a setting's save button.
     */
    #[Computed]
    public string $saveLabel {
        get => __('core.pages.settings.save_label');
    }

    /**
     * The word on a changed setting's reset button.
     */
    #[Computed]
    public string $resetLabel {
        get => __('core.pages.settings.reset_label');
    }

    /**
     * The line at the top that says which settings of the open section differ from their default.
     */
    #[Computed]
    public string $changedLine {
        get => $this->changedLineOf();
    }

    /**
     * The words beside a setting a user changed.
     */
    #[Computed]
    public string $changedLabel {
        get => __('core.pages.settings.changed_label');
    }

    /**
     * The words before a setting's default.
     */
    #[Computed]
    public string $defaultLabel {
        get => __('core.pages.settings.default_label');
    }

    /**
     * The words on a changed number's cancel button.
     */
    #[Computed]
    public string $cancelLabel {
        get => __('core.pages.settings.cancel_label');
    }

    /**
     * The label of the search that filters the open section's settings.
     */
    #[Computed]
    public string $searchLabel {
        get => __('core.pages.settings.search_label');
    }

    /**
     * What the page says when no setting holds the words searched for.
     */
    #[Computed]
    public string $noMatchText {
        get => __('core.pages.settings.no_match_text');
    }

    /**
     * What the page says when the open section has no settings.
     */
    #[Computed]
    public string $emptyText {
        get => __('core.pages.settings.empty_text');
    }

    /**
     * The panel beside the settings, with the child screens of the settings as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The section of the settings the page shows.
     */
    abstract public static function section(): SettingGroup;

    /**
     * The settings page under the app's pages.
     */
    #[Override]
    final public function component(): string
    {
        return 'settings/Index';
    }

    /**
     * The component the open section shows above its settings; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function sectionContent(): Option
    {
        return None::create();
    }

    /**
     * The panel the page has open; none for the settings alone.
     *
     * @return Option<class-string<SettingsPanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The open section with its settings.
     */
    private function sectionData(): SettingGroupData
    {
        $section = static::section();

        return SettingGroupData::from([
            'key' => $section->value,
            'title' => $section->label(),
            'line' => $section->line(),
            'settings' => $this->sectionSettings(),
        ]);
    }

    /**
     * The groups of links: the journal's own sections with the setups, then the sections of the domains.
     *
     * @return list<SectionLinkGroupData>
     */
    private function sectionGroupsOf(): array
    {
        $journalLinks = array_map($this->sectionLinkOf(...), self::journalSections());
        $setupsLabel = __('core.pages.settings.setups_label');
        $setupsHref = route('settings.setups');
        $domainLinks = array_map($this->domainLinkOf(...), self::domainSections());
        $diagnosticLinks = array_map($this->diagnosticLinkOf(...), self::diagnosticSections());

        return [
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.journal'),
                'links' => [...$journalLinks, SectionLinkData::of($setupsLabel, $setupsHref, false)],
            ]),
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.domains'),
                'links' => $domainLinks,
            ]),
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.diagnostics'),
                'links' => $diagnosticLinks,
            ]),
        ];
    }

    /**
     * The link to one section, marked when it is the open one.
     */
    private function sectionLinkOf(SettingGroup $group): SectionLinkData
    {
        $href = self::hrefOf($group);
        $isCurrent = $group->is(static::section());

        return SectionLinkData::of($group->label(), $href, $isCurrent);
    }

    /**
     * The link to a domain's section, with the note that the domain is on.
     */
    private function domainLinkOf(SettingGroup $group): SectionLinkData
    {
        return $this->sectionLinkOf($group)->withNote(__('core.pages.settings.domain_on_note'), LinkNoteTone::Muted);
    }

    /**
     * The link to a diagnostics section, with what it is doing as its note.
     */
    private function diagnosticLinkOf(SettingGroup $group): SectionLinkData
    {
        return $this->sectionLinkOf($group)->withNote(__('core.pages.settings.recording_note'), LinkNoteTone::Good);
    }

    /**
     * The panel beside the settings.
     */
    private function panelOf(): PagePanelData
    {
        $open = $this->openPanelPage();
        $tabs = $this->childScreens->tabsOf(SettingsPanelPageLayout::class, []);
        $closeHref = route('settings');

        return PagePanelData::ofChildScreens('settings', __('core.pages.settings.panel_label'), $tabs, $open, $closeHref);
    }

    /**
     * How many settings of the open section differ from their default, with their names.
     */
    private function changedLineOf(): string
    {
        $changed = array_values(array_filter($this->sectionSettings(), self::isChanged(...)));
        $names = implode(', ', array_column($changed, 'label'));

        return trans_choice('core.pages.settings.changed_line', count($changed), ['names' => $names]);
    }

    /**
     * Every setting of the open section, in the order they are declared.
     *
     * @return list<SettingData>
     */
    private function sectionSettings(): array
    {
        return array_values(array_filter($this->settings->all(), $this->isInSection(...)));
    }

    /**
     * Whether the setting shows in the open section.
     */
    private function isInSection(SettingData $setting): bool
    {
        return $setting->group->is(static::section());
    }

    /**
     * The sections that belong to the journal itself, in the order they show.
     *
     * @return list<SettingGroup>
     */
    private static function journalSections(): array
    {
        return [SettingGroup::Agents, SettingGroup::Instructions, SettingGroup::Updates];
    }

    /**
     * The sections that belong to a domain, in the order they show.
     *
     * @return list<SettingGroup>
     */
    private static function domainSections(): array
    {
        return [SettingGroup::Memory, SettingGroup::Skills, SettingGroup::Storage];
    }

    /**
     * The sections that show what the journal is doing, in the order they show.
     *
     * @return list<SettingGroup>
     */
    private static function diagnosticSections(): array
    {
        return [SettingGroup::RequestLog];
    }

    /**
     * The address of a section's page.
     */
    private static function hrefOf(SettingGroup $group): string
    {
        return match ($group) {
            SettingGroup::Agents => route('settings'),
            SettingGroup::Memory => route('settings.memory'),
            SettingGroup::Skills => route('settings.skills'),
            SettingGroup::Instructions => route('settings.instructions'),
            SettingGroup::Storage => route('settings.storage'),
            SettingGroup::Updates => route('settings.updates'),
            SettingGroup::RequestLog => route('settings.request-log'),
        };
    }

    /**
     * Whether a user changed the setting from its default.
     */
    private static function isChanged(SettingData $setting): bool
    {
        return $setting->isChanged;
    }
}
