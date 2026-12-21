<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file a subagent changed, with the lines it added and removed in all, and each change.
 */
#[TypeScript]
final class SubagentFileData extends JournalData
{
    /**
     * @param  string  $path
     * @param  int  $added
     * @param  int  $removed
     * @param  list<ChatFileEditData>  $edits  the newest first
     */
    public function __construct(
        public readonly string $path,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(ChatFileEditData::class)]
        public readonly array $edits,
    ) {}

    /**
     * The changes of one file together.
     *
     * @param  Collection<int, DriverRunFileChangeResource>  $changes
     * @return self
     */
    public static function fromChanges(Collection $changes): self
    {
        return new self(
            $changes->firstOrFail()->path,
            (int) $changes->sum('added'),
            (int) $changes->sum('removed'),
            array_values(ChatFileEditData::collect($changes->all())),
        );
    }
}
