<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Attributes\Live;
use App\Http\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Live(Live::AGENT_ACTIVITY)]
final class ChatWindowData extends Data
{
    /**
     * @use Buildable<ChatWindowDataFields>
     */
    use Buildable;

    use ChatProperties;

    protected const string FIELDS = ChatWindowDataFields::class;
}
