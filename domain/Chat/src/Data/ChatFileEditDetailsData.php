<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The recorded changes for an open file edit row.
 */
#[TypeScript]
final class ChatFileEditDetailsData extends JournalData
{
    /**
     * @param  string  $path
     * @param  string  $editKey
     * @param  list<ChatFileEditData>  $edits
     */
    public function __construct(
        public readonly string $path,
        public readonly string $editKey,
        #[DataCollectionOf(ChatFileEditData::class)]
        public readonly array $edits,
    ) {}
}
