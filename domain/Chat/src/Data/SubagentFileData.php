<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Illuminate\Support\Collection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file a subagent changed, with the lines it added and removed in all.
 */
#[TypeScript]
final class SubagentFileData extends JournalData
{
    public function __construct(
        public readonly string $path,
        public readonly int $added,
        public readonly int $removed,
    ) {}

    /**
     * The changes of one file together.
     *
     * @param  Collection<int, DriverRunFileChangeResource>  $changes
     * @return self
     */
    public static function fromChanges(Collection $changes): self
    {
        return new self($changes->firstOrFail()->path, (int) $changes->sum('added'), (int) $changes->sum('removed'));
    }
}
