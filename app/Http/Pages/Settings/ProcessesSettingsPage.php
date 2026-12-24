<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Layouts\Settings\ProcessesPageLayout;
use App\Http\Requests\SettingProcessesRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Processes section of the settings: what agents run now, what waits and what ended lately.
 */
#[TypeScript]
#[PageRequest(SettingProcessesRequest::class)]
#[Route('/settings/processes', 'settings.processes', ['auth'])]
final class ProcessesSettingsPage extends ProcessesPageLayout {}
