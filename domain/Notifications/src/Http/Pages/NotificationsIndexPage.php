<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of notifications alone.
 */
#[TypeScript]
final class NotificationsIndexPage extends NotificationsPageLayout {}
