<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Pages;

use Domain\Core\Inboxes\Http\Layouts\InboxesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of inboxes alone.
 */
#[TypeScript]
final class InboxesIndexPage extends InboxesPageLayout {}
