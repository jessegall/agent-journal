<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Requests\ChatShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with no panel beside it: the tabs of the viewer's chats and its conversation. The page that is open marks its
 * messages as read.
 */
#[TypeScript]
#[Route('/chats/{inbox}', 'chats.show')]
#[PageRequest(ChatShowRequest::class)]
final class ChatShowPage extends ChatPageLayout {}
