<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DomainSwitchData;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use App\Http\Pages\Settings\DomainSettingsPage;
use App\Http\Pages\Settings\DomainSwitchDataResolver;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Requests\DomainRequest;
use App\Http\Screens\Attributes\SettingsOf;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Support\DomainSettingsAddress;
use App\Http\Support\DomainSettingsBlockReader;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * The page object of one domain's section of the settings: its switch, the settings it declares while it is on, and
 * the panels the domain offers beside its section.
 */
abstract class DomainSettingsPageLayout extends SettingsPageLayout
{
    #[Hidden, FromContainer(DomainRequest::class)]
    public DomainRequest $request;

    #[Hidden, FromContainer(DomainSettingsBlockReader::class)]
    public DomainSettingsBlockReader $blocks;

    /**
     * The domain's switch, with the domains that go off or come on with it.
     */
    #[DataResolver(DomainSwitchDataResolver::class, reloadSignals: [DomainSwitchEvent::class])]
    public LiveProp|DomainSwitchData $domainSwitch;

    /**
     * What the domain shows above its settings, read again as it changes; null for a domain with only its settings.
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, unknown> | null')]
    public LiveProp $settingsBlock {
        get => DataResolver::liveReadWithLateSignals($this->blockContent(...), $this->blockReloadSignals(...));
    }

    /**
     * The domain under its name, with its settings.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $domain = $this->request->domain();
        $settings = new Collection($this->settings->ofDomain($domain));
        [$domainSettings, $grouped] = $settings->partition(self::isDomainSetting(...));
        $groups = $grouped->groupBy(self::groupKeyOf(...))->map(self::groupOf(...));

        return SettingGroupData::from([
            'key' => DomainRegistry::keyOf($domain),
            'title' => $domain->title(),
            'line' => $domain->description(),
            'settings' => $domainSettings->values()->all(),
            'settingsLabel' => __('core.pages.settings.domain.settings_label'),
            'groups' => $groups->values()->all(),
        ]);
    }

    /**
     * The event groups that change what the domain's settings can be given.
     *
     * @return list<class-string>
     */
    #[Override]
    protected function sectionSignals(): array
    {
        $signals = array_map(
            static fn (SettingDeclaration $setting): array => $setting->reloadSignals,
            $this->request->domain()->settings(),
        );

        return array_values(array_unique(array_merge(...$signals)));
    }

    /**
     * Whether the setting shows with the ones of the domain, not in a group with a title.
     */
    private static function isDomainSetting(SettingData $setting): bool
    {
        return $setting->group->is(SettingGroup::Domain);
    }

    /**
     * The key of the group the setting shows in.
     */
    private static function groupKeyOf(SettingData $setting): string
    {
        return $setting->group->value;
    }

    /**
     * The group with its settings, under its own title and line.
     *
     * @param  Collection<int, SettingData>  $settings
     * @param  string  $key
     * @return SettingGroupData
     */
    private static function groupOf(Collection $settings, string $key): SettingGroupData
    {
        return SettingGroupData::ofGroup(SettingGroup::from($key), $settings->values()->all());
    }

    /**
     * The address of the domain's section.
     */
    #[Override]
    protected function openHref(): string
    {
        return DomainSettingsAddress::of($this->request->domain());
    }

    /**
     * The domain's switch, above its settings.
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(
            PageComponentData::ofPage(DomainSettingsPage::class, 'pages/settings/partials/DomainSwitch'),
        );
    }

    /**
     * What the domain draws above its settings.
     */
    #[Override]
    protected function sectionBlock(): Option
    {
        return $this->openBlock()
            ->filter(static fn (DomainSettingsBlock $block): bool => $block->content()->isDefined())
            ->map(static fn (DomainSettingsBlock $block): PageComponentData => $block->component());
    }

    /**
     * The block of the open domain; none for a domain with only its settings.
     *
     * @return Option<DomainSettingsBlock>
     */
    private function openBlock(): Option
    {
        return $this->blocks->blockOf($this->request->domain());
    }

    /**
     * What the block of the open domain shows; none when it shows nothing.
     *
     * @return Option<JournalData>
     */
    private function blockContent(): Option
    {
        return $this->openBlock()->flatMap(static fn (DomainSettingsBlock $block): Option => $block->content());
    }

    /**
     * The events after which the block of the open domain is read again.
     *
     * @return list<class-string<BusMessage>>
     */
    private function blockReloadSignals(): array
    {
        return $this->openBlock()
            ->map(static fn (DomainSettingsBlock $block): array => $block->reloadSignals())
            ->getOrElse([]);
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
        return $this->request->domain()::class === SettingsOf::of($panel)->domain;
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
}
