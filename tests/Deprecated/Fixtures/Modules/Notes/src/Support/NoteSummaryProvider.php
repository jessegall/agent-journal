<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Support;

use App\Http\Navigation\Enums\Icon;
use App\Deprecated\Records\Contracts\SummaryProvider;
use App\Deprecated\Records\Dtos\RecordSummary;
use App\Deprecated\Records\Dtos\SummaryLine;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\IdList;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * Notes as a short card shows them, its text and the word Note: one read by its id, and a batch in one query; the
 * global scope decides which notes a viewer of the fixture may read.
 */
final readonly class NoteSummaryProvider implements SummaryProvider
{

    public function icon(): Icon
    {
        return Icon::File;
    }
    public function requireReadable(string $id): RecordSummary
    {
        return self::summary(
            Note::query()->whereKey($id)->firstOr(RecordUnavailable::throwing()->forModel(Note::class, $id)),
        );
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $notes = Note::query()->whereKey($flatIds)->get();

        return array_values($notes->map(self::summary(...))->all());
    }

    private static function summary(Note $note): RecordSummary
    {
        return new RecordSummary($note->id, $note->text, lines: [new SummaryLine('kind', 'Note')]);
    }
}
