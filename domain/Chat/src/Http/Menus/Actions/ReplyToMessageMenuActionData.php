<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Writes a reply to one message of the chat.
 */
#[TypeScript]
final class ReplyToMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.reply';

    public function __construct(
        #[Ulid]
        public readonly string $messageId,
    ) {}
}
