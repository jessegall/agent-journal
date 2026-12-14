<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Projects\Dtos\FolderEntry;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a reader's section, such as a record's log line, with an optional note beside it, such as its time, and an
 * optional action on it, such as Review.
 */
#[TypeScript]
final class ReaderLineData extends JournalData
{
    public function __construct(
        public readonly string $text,
        public readonly string|Optional $note,
        public readonly PageActionData|Optional $action = new Optional(),
    ) {}

    /**
     * A file or folder with its size.
     */
    public static function fromFolderEntry(FolderEntry $entry): self
    {
        return self::from(['text' => $entry->name, 'note' => Number::fileSize($entry->bytes)]);
    }

    /**
     * A line with its note and an action on it.
     */
    public static function withAction(string $text, string $note, PageActionData $action): self
    {
        return new self($text, $note, $action);
    }
}
