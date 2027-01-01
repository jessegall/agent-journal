<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The guests who joined a chat, as its members see them above the message box.
 */
#[TypeScript]
final class GuestListData extends JournalData
{
    /**
     * @param  list<GuestRowData>  $guests
     * @param  bool  $canEnd  whether the viewer may end a visit
     * @param  list<string>  $notices  what changed for the viewer because guests read along
     */
    public function __construct(
        #[DataCollectionOf(GuestRowData::class)]
        public readonly array $guests,
        public readonly bool $canEnd,
        public readonly array $notices,
    ) {}
}
