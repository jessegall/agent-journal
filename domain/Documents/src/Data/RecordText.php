<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Support\Data\TextSelection;
use App\Support\MarkdownText;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\Report;
use Domain\Documents\Support\Text\TextReading;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A bounded read of a document or report: its outline with line spans, and the selected part of one revision with
 * the exact lines that continue it.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordText extends Data
{
    /**
     * @param  list<string>  $outline
     */
    public function __construct(
        public readonly string $label,
        public readonly string $revision,
        public readonly string $title,
        public readonly string $abstract,
        public readonly array $outline,
        public readonly string|Optional $text = new Optional(),
        public readonly string|Optional $lines = new Optional(),
        public readonly string|Optional $continuation = new Optional(),
    ) {}

    /**
     * A bounded read of a document revision, or of a report, which has one revision only: its outline, the selected
     * part and the exact continuation.
     */
    public static function of(string $label, DocumentRevision|Report $record, TextSelection $selection): self
    {
        $revision = $record instanceof DocumentRevision ? $record->number : 1;
        $body = MarkdownText::body($record->body);

        $fields = [
            'label' => $label,
            'revision' => (string) $revision,
            'title' => $record->title,
            'abstract' => $record->abstract,
            'outline' => $body->outlineWithLines(),
        ];

        if ($selection->isOutlineOnly()) {
            return self::from($fields);
        }

        $read = TextReading::read($body, $selection, $revision);

        return self::from([...$fields, ...$read]);
    }
}
