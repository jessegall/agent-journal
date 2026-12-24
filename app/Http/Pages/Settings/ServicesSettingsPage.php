<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\ServicesPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingServicesRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Services section of the settings: the journal's own services and the containers of the agent daemon.
 */
#[TypeScript]
#[Route('/settings/services', 'settings.services', ['auth', OwnerGuard::class])]
#[PageRequest(SettingServicesRequest::class)]
final class ServicesSettingsPage extends ServicesPageLayout {}
