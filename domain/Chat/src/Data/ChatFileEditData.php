<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file a chat's agent changed, as the File edits panel shows it: the run's recorded change, keyed by its id.
 */
#[TypeScript]
final class ChatFileEditData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly DriverRunFileChangeResource $change,
    ) {}

    /**
     * The edit a recorded file change shows as.
     *
     * @return self
     */
    public static function fromDriverRunFileChangeResource(DriverRunFileChangeResource $change): self
    {
        return new self($change->id, $change);
    }
}
