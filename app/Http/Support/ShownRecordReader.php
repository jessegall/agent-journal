<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\ListedRecord;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the record a dialog is about, among those the viewer sees; one that is not there is not found.
 */
final readonly class ShownRecordReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The reference to the record of the text.
     */
    public function referenceTo(string $text): RecordReference
    {
        return RecordReference::of($this->recordOf($text));
    }

    /**
     * The title of the record of the text, as its list shows it; one that stands in no list is not found.
     */
    public function titleOf(string $text): string
    {
        $record = $this->recordOf($text);

        if (! $record instanceof ListedRecord) {
            throw new NotFoundHttpException();
        }

        return $record->toListItem()->label;
    }

    /**
     * The record of the text.
     */
    private function recordOf(string $text): RootModel
    {
        return RecordReference::findInText($text)
            ->flatMap($this->records->findShownRecord(...))
            ->getOrThrow(new NotFoundHttpException());
    }
}
