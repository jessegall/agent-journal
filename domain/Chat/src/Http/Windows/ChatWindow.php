<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Windows;

use App\Events\Web\AgentActivityChanged;
use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use App\Web\Attributes\CopyScoped;
use App\Web\Attributes\Live;
use App\Web\Attributes\Optional as OptionalProp;
use App\Web\Attributes\WindowOnly;
use Domain\Chat\Data\ChatWindowData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, WindowOnly, CopyScoped, OptionalProp, Live([AgentActivityChanged::class])]
final class ChatWindow extends NativeWindow
{
    protected const string RENDERER = 'pages/chat/HomeChatWindow';

    public function __construct(string $key, public readonly ChatWindowData $props)
    {
        parent::__construct($key);
    }
}
