<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Core\Inboxes\Http\Layouts\InboxesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of inboxes alone.
 */
#[TypeScript]
#[Route('/inboxes', 'inboxes.index')]
final class InboxesIndexPage extends InboxesPageLayout {}
