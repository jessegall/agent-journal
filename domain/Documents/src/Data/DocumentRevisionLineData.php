<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\JournalData;
use Domain\Documents\Models\DocumentRevision;
use Illuminate\Support\Carbon;

/**
 * A revision of a document in the list an agent reads: its number, who saved it and when.
 */
final class DocumentRevisionLineData extends JournalData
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
    public static function fromRevision(DocumentRevision $revision): self
    {
        return self::from([
            'revision' => $revision->number,
            'actor' => $revision->actor_id,
            'savedAt' => $revision->created_at,
        ]);
    }
}
