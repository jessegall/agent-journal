<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Pages;

use Domain\Inboxes\Http\Layouts\InboxesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of inboxes alone.
 */
#[TypeScript]
final class InboxesIndexPage extends InboxesPageLayout {}
