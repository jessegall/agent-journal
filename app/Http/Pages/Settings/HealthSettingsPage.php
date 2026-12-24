<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\HealthPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingHealthRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Health section of the settings: how fast the journal is, what waits or fails, and how full the machine is.
 */
#[TypeScript]
#[PageRequest(SettingHealthRequest::class)]
#[Route('/settings/health', 'settings.health', ['auth', OwnerGuard::class])]
final class HealthSettingsPage extends HealthPageLayout {}
