<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings alone, without a panel open beside them.
 */
#[TypeScript]
#[Route('/settings', 'settings', ['auth'])]
final class SettingsPage extends SettingsPageLayout {}
