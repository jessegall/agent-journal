<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Quotes one message of the chat in the composer.
 */
#[TypeScript]
final class QuoteMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.quote';

    public function __construct(
        #[Ulid]
        public readonly string $messageId,
    ) {}
}
