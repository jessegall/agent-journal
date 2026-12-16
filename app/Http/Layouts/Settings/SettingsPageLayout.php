<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Settings;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\SectionLinkData;
use App\Http\Data\SectionLinkGroupData;
use App\Http\Data\UpdateBarData;
use App\Http\Pages\PageObject;
use App\Http\Pages\Settings\ChangedSettingsData;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\SettingSearchSectionData;
use App\Http\Pages\Settings\SettingSearchSectionsResolver;
use App\Http\Pages\Settings\UpdateBarDataResolver;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Contracts\PanelScreen;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use Inertia\OptionalProp;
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
 * The page object of one section of the settings: a link to every section beside it, the journal's own sections and
 * every domain, the open section's settings with their labels, values and defaults and the panels it offers beside it,
 * and every section's settings for the search in the header.
 */
abstract class SettingsPageLayout extends PageObject implements Screen
{
    /**
     * The sections of the journal's own settings, in the order they show, by the name of their page's route.
     *
     * @var array<string, SettingGroup>
     */
    public const array JOURNAL_SECTIONS = [
        'settings' => SettingGroup::System,
    ];

    /**
     * The sections that show what the journal is doing, in the order they show, by the name of their page's route.
     *
     * @var array<string, SettingGroup>
     */
    private const array DIAGNOSTIC_SECTIONS = [
        'settings.request-log' => SettingGroup::RequestLog,
        'settings.services' => SettingGroup::Services,
    ];

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(Settings::class)]
    public Settings $settings;

    #[Hidden, FromContainer(DomainRegistry::class)]
    public DomainRegistry $domains;

    #[Computed]
    public string $title {
        get => __('core.pages.settings.title');
    }

    /**
     * The open section: its title, its line and its settings.
     */
    #[Computed]
    public ClosureLazy|SettingGroupData $section {
        get => Lazy::closure($this->openSection(...));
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
     * The bar above the settings while the journal updates itself and a few minutes after; none when no update shows.
     */
    #[DataResolver(UpdateBarDataResolver::class)]
    public ClosureLazy|UpdateBarData|null $updateBar;

    /**
     * What the open section shows above its settings; none for a section with only its settings.
     */
    #[Computed]
    public PageComponentData|null $sectionComponent {
        get => $this->sectionContent()->getOrElse(null);
    }

    /**
     * How many settings of the open section differ from their default, with the action that resets them all; none while
     * every setting has its default.
     */
    #[Computed]
    public ClosureLazy|ChangedSettingsData|null $changedSettings {
        get => Lazy::closure($this->changedSettingsOf(...));
    }

    /**
     * The hidden words beside the mark of a setting a user changed.
     */
    #[Computed]
    public string $changedLabel {
        get => __('core.pages.settings.changed_label');
    }

    /**
     * The hidden words while a setting's value is saved.
     */
    #[Computed]
    public string $savingLabel {
        get => __('core.pages.settings.saving_label');
    }

    /**
     * The hidden words once a setting's value is saved.
     */
    #[Computed]
    public string $savedLabel {
        get => __('core.pages.settings.saved_label');
    }

    /**
     * The label of the search in the page's header, which searches every section.
     */
    #[Computed]
    public string $searchLabel {
        get => __('core.pages.settings.search_label');
    }

    /**
     * The label of the button that clears the search.
     */
    #[Computed]
    public string $clearSearchLabel {
        get => __('core.pages.settings.clear_search_label');
    }

    /**
     * The label of the link from a section's search results to the section.
     */
    #[Computed]
    public string $openSectionLabel {
        get => __('core.pages.settings.open_section_label');
    }

    /**
     * Every section with its settings, for the search in the page's header; read on its first keystroke.
     *
     * @var list<SettingSearchSectionData>
     */
    #[DataCollectionOf(SettingSearchSectionData::class)]
    #[DataResolver(SettingSearchSectionsResolver::class)]
    public OptionalProp|array $searchSections;

    /**
     * What the page says when the open section has no settings.
     */
    #[Computed]
    public string $emptyText {
        get => __('core.pages.settings.empty_text');
    }

    /**
     * The panel beside the open section, with the panels the section offers as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The settings page under the app's pages.
     */
    #[Override]
    final public function component(): string
    {
        return 'settings/Index';
    }

    /**
     * The open section: its key, its title, its line and its settings.
     */
    abstract protected function openSection(): SettingGroupData;

    /**
     * The address of the open section, whose link the sidebar marks.
     */
    abstract protected function openHref(): string;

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
     * The panel the page has open; none for the section alone.
     *
     * @return Option<class-string<PanelScreen>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The tabs of the panels the open section offers beside it; none by default.
     *
     * @return list<ChildScreenTabData>
     */
    protected function panelTabs(): array
    {
        return [];
    }

    /**
     * The groups of links: the journal's own sections, then every domain by its name, then the sections that show what
     * the journal is doing.
     *
     * @return list<SectionLinkGroupData>
     */
    private function sectionGroupsOf(): array
    {
        $journalLinks = $this->sectionLinksOf(self::JOURNAL_SECTIONS);
        $domainLinks = collect($this->domains->listed())->map($this->domainLinkOf(...))->sortBy('label');
        $diagnosticLinks = $this->sectionLinksOf(self::DIAGNOSTIC_SECTIONS);

        return [
            SectionLinkGroupData::from(['label' => __('core.pages.settings.groups.journal'), 'links' => $journalLinks]),
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.domains'),
                'links' => $domainLinks->values()->all(),
            ]),
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.diagnostics'),
                'links' => $diagnosticLinks,
            ]),
        ];
    }

    /**
     * The links to the sections, the open one marked.
     *
     * @param  array<string, SettingGroup>  $sections  each section by the name of its page's route
     * @return list<SectionLinkData>
     */
    private function sectionLinksOf(array $sections): array
    {
        return array_map($this->sectionLinkOf(...), array_keys($sections), $sections);
    }

    /**
     * The link to one of the journal's own sections, by the name of its page's route, marked when it is the open one.
     */
    private function sectionLinkOf(string $routeName, SettingGroup $group): SectionLinkData
    {
        $href = route($routeName);
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($group->label(), $href, $isCurrent);
    }

    /**
     * The link to a domain's page, marked when it is the open one.
     */
    private function domainLinkOf(Domain $domain): SectionLinkData
    {
        $href = route('settings.domains.show', DomainRegistry::keyOf($domain));
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($domain->label(), $href, $isCurrent);
    }

    /**
     * The panel beside the open section, which closes back to the section alone.
     */
    private function panelOf(): PagePanelData
    {
        $open = $this->openPanelPage();
        $tabs = $this->panelTabs();
        $closeHref = $this->openHref();

        return PagePanelData::ofChildScreens('settings', __('core.pages.settings.panel_label'), $tabs, $open, $closeHref);
    }

    /**
     * How many settings of the open section differ from their default, with Reset all; none while none differs.
     */
    private function changedSettingsOf(): ChangedSettingsData|null
    {
        $changed = array_values(array_filter($this->openSection()->settings, self::isChanged(...)));

        if ($changed === []) {
            return null;
        }

        return ChangedSettingsData::ofSettings($changed);
    }

    /**
     * Whether a user changed the setting from its default.
     */
    private static function isChanged(SettingData $setting): bool
    {
        return $setting->isChanged;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->title;
    }
}
