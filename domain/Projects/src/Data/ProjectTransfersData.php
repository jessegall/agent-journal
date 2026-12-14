<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The newest transfer of each direction of a linked project, read when its dialog opens.
 */
#[TypeScript]
final class ProjectTransfersData extends JournalData
{
    /**
     * @param  list<TransferViewData>  $transfers
     */
    public function __construct(
        #[DataCollectionOf(TransferViewData::class)]
        public readonly array $transfers,
    ) {}
}
