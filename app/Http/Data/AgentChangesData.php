<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent whose files would change after publishing, by its name, with each file that changes.
 */
#[TypeScript]
final class AgentChangesData extends JournalData
{
    /**
     * @param  string  $actorId
     * @param  string  $name
     * @param  list<PublishedFileChangeData>  $files
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        #[DataCollectionOf(PublishedFileChangeData::class)]
        public readonly array $files,
    ) {}
}
