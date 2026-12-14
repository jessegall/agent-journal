<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of notifications alone.
 */
#[TypeScript]
#[Route('/notifications', 'notifications.index')]
final class NotificationsIndexPage extends NotificationsPageLayout {}
