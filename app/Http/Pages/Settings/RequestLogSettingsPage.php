<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\RequestLogPageLayout;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Request log section of the settings: the newest requests the journal served.
 */
#[TypeScript]
#[Route('/settings/request-log', 'settings.request-log', ['auth'])]
final class RequestLogSettingsPage extends RequestLogPageLayout {}
