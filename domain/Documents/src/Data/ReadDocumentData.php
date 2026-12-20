<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Documents\Enums\DocumentScope;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;

/**
 * Which part of a document to read.
 */
final class ReadDocumentData extends CommandData
{
    /**
     * @param  DocumentScope  $scope
     * @param  Option<string>  $chapter  the number or the heading of the chapter to read
     * @param  Option<int>  $fromLine  the first line to read
     * @param  Option<int>  $toLine  the last line to read; the last of the document when left out
     */
    public function __construct(
        public readonly DocumentScope $scope,
        #[RequiredIf('scope', DocumentScope::Chapter->value)]
        public readonly Option $chapter,
        #[RequiredIf('scope', DocumentScope::Lines->value), Min(1)]
        public readonly Option $fromLine,
        #[Min(1)]
        public readonly Option $toLine,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  DocumentScope  $scope
     * @param  string|Option<string>|null  $chapter
     * @param  int|Option<int>|null  $fromLine
     * @param  int|Option<int>|null  $toLine
     * @return static
     */
    public static function new(
        DocumentScope $scope,
        string|Option|null $chapter = null,
        int|Option|null $fromLine = null,
        int|Option|null $toLine = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
