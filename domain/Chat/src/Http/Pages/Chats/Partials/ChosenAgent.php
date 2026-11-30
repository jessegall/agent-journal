<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats\Partials;

use App\Events\Web\AgentActivityChanged;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Web\Attributes\Live;
use Domain\Chat\Data\ChatData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
#[Live([AgentActivityChanged::class])]
final class ChosenAgent extends Component
{
    protected const string RENDERER = 'pages/chat/ChosenAgent';

    public function __construct(string $key, public readonly ChatData $props)
    {
        parent::__construct($key);
    }
}
