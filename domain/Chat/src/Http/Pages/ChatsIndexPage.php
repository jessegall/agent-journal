<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\Http\Layouts\ChatsPageLayout;
use Domain\Chat\Http\Requests\ChatIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of chats alone.
 */
#[TypeScript]
#[Route('/chats', 'chats.index')]
#[PageRequest(ChatIndexRequest::class)]
final class ChatsIndexPage extends ChatsPageLayout {}
