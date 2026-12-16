<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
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
     * The dialog component.
     */
    private const string DIALOG_COMPONENT = 'components/deletion/DeleteDialog';

    /**
     * @param  string  $recordId
     * @param  string  $title
     * @param  string  $line
     * @param  list<ReaderSectionData>  $sections
     * @param  PageActionData  $deleteAction
     */
    public function __construct(
        #[Ulid]
        public readonly string $recordId,
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
        public readonly PageActionData $deleteAction,
    ) {}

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
        return new self($recordId, $title, $line, $sections, $delete->asDangerous());
    }

    /**
     * The dialog that shows what would be lost with the record, under the name an action opens it by.
     */
    public static function pageDialog(string $name, string $recordId): PageDialogData
    {
        return PageDialogData::ofCoreComponent($name, self::DIALOG_COMPONENT, ['recordId' => $recordId]);
    }
}
