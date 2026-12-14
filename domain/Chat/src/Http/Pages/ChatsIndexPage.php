<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\ChatsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of chats alone.
 */
#[TypeScript]
#[Route('/chats', 'chats.index')]
final class ChatsIndexPage extends ChatsPageLayout {}
