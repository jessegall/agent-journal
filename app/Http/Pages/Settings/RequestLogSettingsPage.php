<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\RequestLogPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingRequestLogRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Request log section of the settings: the newest requests the journal served.
 */
#[TypeScript]
#[Route('/settings/request-log', 'settings.request-log', ['auth', OwnerGuard::class])]
#[PageRequest(SettingRequestLogRequest::class)]
final class RequestLogSettingsPage extends RequestLogPageLayout {}
