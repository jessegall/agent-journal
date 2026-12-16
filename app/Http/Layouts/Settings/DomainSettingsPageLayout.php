<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\PageComponentData;
use App\Http\Pages\Settings\DomainSettingsPage;
use App\Http\Pages\Settings\DomainSwitchDataResolver;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Requests\DomainRequest;
use App\Http\Screens\Data\ChildScreenTabData;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one domain's section of the settings: its switch, the settings it declares while it is on, and
 * the panels the domain offers beside its section.
 */
abstract class DomainSettingsPageLayout extends SettingsPageLayout
{
    #[Hidden, FromContainer(DomainRequest::class)]
    public DomainRequest $request;

    /**
     * The domain's switch, with the domains that go off or come on with it.
     */
    #[DataResolver(DomainSwitchDataResolver::class)]
    public ClosureLazy|DomainSwitchData $domainSwitch;

    /**
     * The domain under its name, with its settings.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $domain = $this->request->domain();

        return SettingGroupData::from([
            'key' => DomainRegistry::keyOf($domain),
            'title' => $domain->label(),
            'line' => self::lineOf($domain),
            'settings' => $this->settings->ofDomain($domain),
            'settingsLabel' => Some::create(__('core.pages.settings.domain.settings_label')),
        ]);
    }

    /**
     * The address of the domain's section.
     */
    #[Override]
    protected function openHref(): string
    {
        return route('settings.domains.show', $this->request->key());
    }

    /**
     * The domain's switch, above its settings.
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(DomainSettingsPage::class, 'pages/settings/partials/DomainSwitch'));
    }

    /**
     * The panels the open domain offers beside its section.
     *
     * @return list<ChildScreenTabData>
     */
    #[Override]
    protected function panelTabs(): array
    {
        $panels = $this->childScreens->childrenOf(DomainSettingsPanelPageLayout::class);
        $sectionPanels = array_filter($panels, $this->isPanelOfOpenDomain(...));

        return array_values(array_map($this->tabOf(...), $sectionPanels));
    }

    /**
     * Whether the panel belongs to the domain the address names.
     *
     * @param  class-string<DomainSettingsPanelPageLayout>  $panel
     * @return bool
     */
    private function isPanelOfOpenDomain(string $panel): bool
    {
        return $this->request->domain()::class === $panel::domain();
    }

    /**
     * The tab of a panel at its address beside the open domain.
     *
     * @param  class-string<DomainSettingsPanelPageLayout>  $panel
     * @return ChildScreenTabData
     */
    private function tabOf(string $panel): ChildScreenTabData
    {
        return ChildScreenTabData::ofPage($panel, ['domain' => $this->request->key()]);
    }

    /**
     * The line under the domain's name: a core domain is never switched off.
     */
    private static function lineOf(Domain $domain): string
    {
        if ($domain instanceof CoreDomain) {
            return __('core.pages.settings.domain.core_line');
        }

        return __('core.pages.settings.domain.line');
    }
}
