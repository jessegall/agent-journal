<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Chat\Data\ChatData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ChatPart extends Component
{
    protected const string RENDERER = 'pages/chat/ChatPart';

    public function __construct(string $key, public readonly ChatData $props)
    {
        parent::__construct($key);
    }
}
