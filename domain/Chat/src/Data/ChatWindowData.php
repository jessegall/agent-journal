<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Http\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ChatWindowData extends Data
{
    /**
     * @use Buildable<ChatWindowDataFields>
     */
    use Buildable;

    use ChatProperties;

    protected const string FIELDS = ChatWindowDataFields::class;
}
