<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Events\ExtensionLookupEvent;
use App\Engine\Extensions\Events\ExtensionRecordEvent;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ExtensionDetailData;
use App\Http\Data\ExtensionFetchData;
use App\Http\Layouts\Settings\ExtensionsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingExtensionRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Support\DomainSwitchReader;
use App\Http\Support\ExtensionFrames;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One extension: what it is, the version that runs and its data.
 */
#[TypeScript]
#[PageRequest(SettingExtensionRequest::class)]
#[Route('/settings/extensions/{extension}', 'settings.extensions.show', ['auth', OwnerGuard::class])]
final class ExtensionSettingsPage extends ExtensionsPageLayout
{
    #[Hidden, FromContainer(SettingExtensionRequest::class)]
    public SettingExtensionRequest $request;

    #[Hidden, FromContainer(DomainSwitchReader::class)]
    public DomainSwitchReader $switches;

    /**
     * The version that runs and what it adds, read again as an install or a switch changes.
     */
    #[DataResolver(ExtensionDetailDataResolver::class, reloadSignals: [
        ExtensionRecordEvent::class,
        UpdateEvent::class,
        DomainSwitchEvent::class,
    ])]
    public LiveProp|ExtensionDetailData $detail;

    /**
     * How the viewer's last look stands, by which the page follows an Update; none when they asked for none lately.
     *
     * @var LiveProp|Option<ExtensionFetchData>
     */
    #[DataResolver(ExtensionFetchDataResolver::class, reloadSignals: [ExtensionLookupEvent::class])]
    public LiveProp|Option $extensionFetch;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $extension = $this->request->extension();

        return SettingGroupData::from([
            'key' => 'extensions',
            'title' => ExtensionFrames::nameOf($extension),
            'line' => $extension->installedFacts()
                ->flatMap(static fn (ExtensionFacts $facts) => $facts->description),
            'settings' => [],
            'groups' => $this->domainGroupsOf($extension),
            'back' => $this->backToList(),
            'isHeadless' => true,
        ]);
    }

    /**
     * The settings of each running domain of an extension of several, under the domain's title; none for one of one.
     *
     * @param  Extension  $extension
     * @return list<SettingGroupData>
     */
    private function domainGroupsOf(Extension $extension): array
    {
        $domains = array_filter(
            $this->switches->domainsOfExtension($extension),
            fn (Domain $domain): bool => DomainFolder::isOfExtension($domain::class)
                && $this->domains->runs($domain::class),
        );

        $groups = array_map(
            fn (Domain $domain): SettingGroupData => SettingGroupData::from([
                'key' => DomainRegistry::keyOf($domain),
                'title' => $domain->title(),
                'line' => $domain->description(),
                'settings' => $this->settings->ofDomain($domain),
            ]),
            $domains,
        );

        return array_values(
            array_filter($groups, static fn (SettingGroupData $group): bool => $group->settings !== []),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ExtensionDetail'));
    }
}
