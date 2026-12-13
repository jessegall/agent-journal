<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Gives one message of the chat a reaction.
 */
#[TypeScript]
final class ReactToMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.react';

    public function __construct(
        #[Ulid]
        public readonly string $messageId,
        public readonly string $reaction,
    ) {}
}
