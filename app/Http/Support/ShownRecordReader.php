<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\ViewerOnlyRecord;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\ListedRecord;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the record a dialog is about, among those the viewer sees; one that is not there is not found.
 */
final readonly class ShownRecordReader
{
    public function __construct(private RecordTypeRegistry $records, private CurrentActor $current) {}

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
     * The reference of the text, for one who may decide who else sees the record; not found for anyone else.
     */
    public function sharableReferenceTo(string $text): RecordReference
    {
        $record = $this->referenceTo($text);

        $this->assertSharable($text);

        return $record;
    }

    /**
     * Finds nothing for a record only its viewers may see whose sharing the one who acts may not decide.
     */
    private function assertSharable(string $text): void
    {
        $record = $this->recordOf($text);

        if (! $record instanceof ViewerOnlyRecord) {
            return;
        }

        try {
            $record->assertSharableBy($this->current->actor());
        } catch (DomainRefusal $refusal) {
            throw new NotFoundHttpException(previous: $refusal);
        }
    }

    /**
     * What a user has to know before sharing the record of the text; none for a record that says nothing.
     *
     * @param  string  $text
     * @return Option<string>
     */
    public function shareNoteOf(string $text): Option
    {
        $record = $this->recordOf($text);

        if ($record instanceof ViewerOnlyRecord) {
            return $record->shareNote();
        }

        return new None();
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
