<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The older chats of an account, to choose which ones reach the repository of their project alone.
 */
#[TypeScript]
final class LimitChatsFormData extends JournalData
{
    /**
     * @param  list<LimitedChatData>  $chats
     * @param  string  $storeHref
     */
    public function __construct(
        #[DataCollectionOf(LimitedChatData::class)]
        public readonly array $chats,
        public readonly string $storeHref,
    ) {}
}
