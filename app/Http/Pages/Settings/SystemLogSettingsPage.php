<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\SystemLogPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingSystemLogRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The System log section of the settings: what the journal logged.
 */
#[TypeScript]
#[Route('/settings/system-log', 'settings.system-log', ['auth', OwnerGuard::class])]
#[PageRequest(SettingSystemLogRequest::class)]
final class SystemLogSettingsPage extends SystemLogPageLayout {}
