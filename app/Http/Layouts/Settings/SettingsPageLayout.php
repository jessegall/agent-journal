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
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\UpdateBarDataResolver;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Contracts\Screen;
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
 * The page object of one section of the settings: a link to every section beside it, the journal's own sections and
 * every domain, and the open section's settings with their labels, values and defaults, with the panels any domain adds
 * to the settings as child screens beside them.
 */
abstract class SettingsPageLayout extends PageObject implements Screen
{
    /**
     * The sections of the journal's own settings, in the order they show, by the name of their page's route.
     *
     * @var array<string, SettingGroup>
     */
    private const array JOURNAL_SECTIONS = [
        'settings' => SettingGroup::Agents,
        'settings.instructions' => SettingGroup::Instructions,
        'settings.updates' => SettingGroup::Updates,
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
     * The panel the page has open; none for the settings alone.
     *
     * @return Option<class-string<SettingsPanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The groups of links: the journal's own sections with the setups, then every domain by its name, then the sections
     * that show what the journal is doing.
     *
     * @return list<SectionLinkGroupData>
     */
    private function sectionGroupsOf(): array
    {
        $journalLinks = $this->sectionLinksOf(self::JOURNAL_SECTIONS);
        $setupsLabel = __('core.pages.settings.setups_label');
        $setupsHref = route('settings.setups');
        $domainLinks = collect($this->domains->listed())->map($this->domainLinkOf(...))->sortBy('label');
        $diagnosticLinks = $this->sectionLinksOf(self::DIAGNOSTIC_SECTIONS);

        return [
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.journal'),
                'links' => [...$journalLinks, SectionLinkData::of($setupsLabel, $setupsHref, false)],
            ]),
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
        $changed = array_values(array_filter($this->openSection()->settings, self::isChanged(...)));
        $names = implode(', ', array_column($changed, 'label'));

        return trans_choice('core.pages.settings.changed_line', count($changed), ['names' => $names]);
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
