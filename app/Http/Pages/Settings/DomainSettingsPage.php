<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\DomainSettingsPageLayout;
use App\Http\Requests\SettingDomainShowRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of one domain: its switch, and the settings it declares while it is on.
 */
#[TypeScript]
#[Route('/settings/domains/{domain}', 'settings.domains.show', ['auth'])]
#[PageRequest(SettingDomainShowRequest::class)]
final class DomainSettingsPage extends DomainSettingsPageLayout {}
