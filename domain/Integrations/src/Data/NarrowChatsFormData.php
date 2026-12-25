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
final class NarrowChatsFormData extends JournalData
{
    /**
     * @param  list<NarrowedChatData>  $chats
     * @param  string  $storeHref
     */
    public function __construct(
        #[DataCollectionOf(NarrowedChatData::class)]
        public readonly array $chats,
        public readonly string $storeHref,
    ) {}
}
