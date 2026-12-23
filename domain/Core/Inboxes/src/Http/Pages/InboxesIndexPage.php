<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Inboxes\Http\Layouts\InboxesPageLayout;
use Domain\Core\Inboxes\Http\Requests\InboxIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of inboxes alone.
 */
#[TypeScript]
#[Route('/inboxes', 'inboxes.index')]
#[PageRequest(InboxIndexRequest::class)]
final class InboxesIndexPage extends InboxesPageLayout {}
