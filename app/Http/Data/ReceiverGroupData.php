<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The choices of one kind under their title, such as the agents.
 */
#[TypeScript]
final class ReceiverGroupData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReceiverChoiceData>  $choices
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReceiverChoiceData::class)]
        public readonly array $choices,
    ) {}
}
