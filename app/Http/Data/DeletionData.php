<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with a project or one of its copies, in sections under the dialog's title and line, and the Delete
 * that agrees to lose exactly that.
 */
#[TypeScript]
final class DeletionData extends JournalData
{
    /**
     * @param  string  $recordId
     * @param  string  $title
     * @param  string  $line
     * @param  list<ReaderSectionData>  $sections
     * @param  PageActionData  $deleteAction
     * @param  Option<CreationFieldData>  $choice  what the user chooses about what stays, sent with the Delete; none when there is
     *                                             nothing to choose
     */
    public function __construct(
        #[Ulid]
        public readonly string $recordId,
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
        public readonly PageActionData $deleteAction,
        public readonly Option $choice = new None(),
    ) {}

    /**
     * The deletion with a choice about what stays.
     *
     * @param  Option<CreationFieldData>  $choice
     * @return self
     */
    public function withChoiceWhenSet(Option $choice): self
    {
        return clone ($this, ['choice' => $choice]);
    }

    /**
     * The deletion of the record with the dialog's title, line and sections, and its Delete, which cannot be undone.
     *
     * @param  string  $recordId
     * @param  string  $title
     * @param  string  $line
     * @param  list<ReaderSectionData>  $sections
     * @param  PageActionData  $delete
     * @return self
     */
    public static function of(
        string $recordId,
        string $title,
        string $line,
        array $sections,
        PageActionData $delete,
    ): self {
        return new self($recordId, $title, $line, $sections, $delete->asDangerous()->removing($recordId));
    }
}
