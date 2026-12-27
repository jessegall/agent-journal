<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\ReceiverGroupData;
use Domain\Books\Enums\BookType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a new book is made from: the type it starts with and what can be chosen for it.
 */
#[TypeScript]
final class NewBookData extends JournalData
{
    /**
     * @param  BookType  $type
     * @param  list<BookTypeData>  $types
     * @param  list<CreationOptionData>  $projects
     * @param  list<ReceiverGroupData>  $writers
     * @param  string  $writer  who writes the book until another is chosen
     * @param  string  $createHref
     */
    public function __construct(
        public readonly BookType $type,
        #[DataCollectionOf(BookTypeData::class)]
        public readonly array $types,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $projects,
        #[DataCollectionOf(ReceiverGroupData::class)]
        public readonly array $writers,
        public readonly string $writer,
        public readonly string $createHref,
    ) {}
}
