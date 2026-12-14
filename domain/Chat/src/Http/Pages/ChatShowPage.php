<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with no panel beside it: the tabs of the viewer's chats and its conversation. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/chats/{inbox}', 'chats.show')]
final class ChatShowPage extends ChatPageLayout {}
