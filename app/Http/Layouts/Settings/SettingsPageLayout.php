<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Settings;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\SettingsDataResolver;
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
 * The page object of the settings: every declared setting with its label, its value and its default, with the panels
 * any domain adds to the settings as child screens beside them; the settings alone open none.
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
     * @var list<SettingGroupData>
     */
    #[DataResolver(SettingsDataResolver::class), DataCollectionOf(SettingGroupData::class)]
    public ClosureLazy|array $groups;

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
     * The line at the top that says which settings differ from their default.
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
     * The label of the search that filters the settings.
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

    #[Computed]
    public string $setupsLabel {
        get => __('core.pages.settings.setups_label');
    }

    /**
     * Where the setups list is.
     */
    #[Computed]
    public string $setupsHref {
        get => route('settings.setups');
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
     * The panel the page has open; none for the settings alone.
     *
     * @return Option<class-string<SettingsPanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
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
     * How many settings differ from their default, with their names.
     */
    private function changedLineOf(): string
    {
        $changed = array_values(array_filter($this->settings->all(), self::isChanged(...)));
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
}
