<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of reminders alone.
 */
#[TypeScript]
#[Route('/reminders', 'reminders.index')]
final class RemindersIndexPage extends RemindersPageLayout {}
