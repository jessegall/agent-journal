<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Domain\Notifications\Http\Requests\NotificationIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of notifications alone.
 */
#[TypeScript]
#[Route('/notifications', 'notifications.index')]
#[PageRequest(NotificationIndexRequest::class)]
final class NotificationsIndexPage extends NotificationsPageLayout {}
