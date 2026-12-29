<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Shell\ProcessQueue;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ResourcesData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Requests\SettingResourcesRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Resources section of the settings: how much of the machine the journal, its agents and their commands may use.
 */
#[TypeScript]
#[Route('/settings/resources', 'settings.resources', ['auth'])]
#[PageRequest(SettingResourcesRequest::class)]
final class ResourcesSettingsPage extends SettingGroupPageLayout
{
    /**
     * The settings the page draws itself, as sliders and a switch that are applied together.
     */
    private const array DRAWN = [
        MachineShares::TOTAL,
        MachineShares::AGENT_MEMORY,
        MachineShares::AGENTS_AT_ONCE,
        ProcessQueue::LIMIT,
        ProcessQueue::SHORT_LIMIT,
        ProcessQueue::WAITS_FOR_MEMORY,
        ProcessQueue::WAITS_FOR_PROCESSOR,
    ];

    /**
     * @var ClosureLazy|Option<ResourcesData>|ResourcesData
     */
    #[DataResolver(ResourcesDataResolver::class)]
    public ClosureLazy|Option|ResourcesData $resources;

    #[Hidden, FromContainer(MachineShares::class)]
    public MachineShares $shares;

    #[Hidden, FromContainer(MachineReader::class)]
    public MachineReader $machine;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $section = $this->sectionOf(SettingGroup::Resources);

        if (! $this->isMachineKnown()) {
            return $section;
        }

        $others = array_filter($section->settings, static fn (SettingData $setting): bool => ! self::isDrawn($setting));

        return SettingGroupData::from([
            'key' => $section->key,
            'title' => $section->title,
            'line' => $this->machineLine(),
            'settings' => array_values($others),
            'settingsLabel' => __('core.pages.settings.resources.between_answers'),
        ]);
    }

    /**
     * Whether the page draws the setting itself, as a slider or a switch.
     */
    private static function isDrawn(SettingData $setting): bool
    {
        return in_array($setting->key, self::DRAWN, true);
    }

    /**
     * What the machine has, such as "24 GB memory · 8 cores".
     */
    private function machineLine(): string
    {
        return __('core.pages.settings.resources.machine', [
            'memory' => (int) round($this->shares->computerBytes()->getOrElse(0) / MachineShares::GIGABYTE),
            'cores' => $this->machine->cores()->getOrElse(1),
        ]);
    }

    /**
     * Whether the machine tells what it has; without that the settings stand there as plain numbers.
     */
    private function isMachineKnown(): bool
    {
        return $this->shares->totalRange()->isDefined() && $this->shares->division()->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openHref(): string
    {
        return route('settings.resources');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Option::when(
            $this->isMachineKnown(),
            static fn (): PageComponentData => PageComponentData::ofPage(
                self::class,
                'pages/settings/partials/Resources',
            ),
        );
    }
}
