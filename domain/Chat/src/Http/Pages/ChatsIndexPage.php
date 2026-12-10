<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use Domain\Chat\Http\Layouts\ChatsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of chats alone.
 */
#[TypeScript]
final class ChatsIndexPage extends ChatsPageLayout {}
