<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of reminders alone.
 */
#[TypeScript]
final class RemindersIndexPage extends RemindersPageLayout {}
