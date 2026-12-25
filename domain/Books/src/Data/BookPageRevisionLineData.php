<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Domain\Books\Models\BookPageRevision;
use Illuminate\Support\Carbon;

/**
 * A revision of a page in the list an agent reads: its number, who saved it and when.
 */
final class BookPageRevisionLineData extends JournalData
{
    /**
     * @param  int  $revision  its number
     * @param  string  $actor  the id of who saved it
     * @param  Carbon  $savedAt
     */
    public function __construct(
        public readonly int $revision,
        public readonly string $actor,
        public readonly Carbon $savedAt,
    ) {}

    /**
     * The line of the revision.
     */
    public static function fromRevision(BookPageRevision $revision): self
    {
        return self::from([
            'revision' => $revision->number,
            'actor' => $revision->actor_id,
            'savedAt' => $revision->created_at,
        ]);
    }
}
