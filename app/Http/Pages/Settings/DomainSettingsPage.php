<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\Data\SettingData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\PageComponentData;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Requests\DomainRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of one domain: its switch, and the settings it declares while it is on.
 */
#[TypeScript]
#[Route('/settings/domains/{domain}', 'settings.domains.show', ['auth'])]
final class DomainSettingsPage extends SettingsPageLayout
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
            'settings' => $this->settingsOf($domain),
        ]);
    }

    /**
     * The address of the domain's page.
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
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/DomainSwitch'));
    }

    /**
     * The domain's settings with their values while it runs; none while it is off, as only a running domain's settings
     * can change.
     *
     * @param  Domain  $domain
     * @return list<SettingData>
     */
    private function settingsOf(Domain $domain): array
    {
        if ($this->domains->runs($domain::class)) {
            return $this->settings->of($domain->settings());
        }

        return [];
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
