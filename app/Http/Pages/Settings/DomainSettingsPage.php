<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Http\Layouts\Settings\DomainSettingsPageLayout;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Requests\SettingDomainShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of one domain: its switch, and the settings it declares while it is on.
 */
#[TypeScript]
#[Route('/settings/domains/{domain}', 'settings.domains.show', ['auth'])]
#[PageRequest(SettingDomainShowRequest::class)]
final class DomainSettingsPage extends DomainSettingsPageLayout implements RedirectingPage
{
    /**
     * The address of the domain's settings now, for one it had before.
     */
    #[Override]
    public function redirection(): Option
    {
        return $this->request->newerAddress();
    }
}
