<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tag that is renamed or joined: its name, how many records it has, and every other tag it can be joined into.
 */
#[TypeScript]
final class TagDialogData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $name
     * @param  int  $count
     * @param  string  $renameHref
     * @param  list<JoinChoiceData>  $choices
     */
    public function __construct(
        public readonly string $title,
        public readonly string $name,
        public readonly int $count,
        public readonly string $renameHref,
        #[DataCollectionOf(JoinChoiceData::class)]
        public readonly array $choices,
    ) {}
}
