<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  Option<string>  $failure  why the last delivery failed; none when it did not
     * @param  Option<PageActionData>  $retry  the action that publishes to the agent again after a failure
     * @param  Option<string>  $note  that the journal uses the agent itself; none for an agent of the user
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        #[DataCollectionOf(PublishedFileChangeData::class)]
        public readonly array $files,
        public readonly Option $failure,
        public readonly Option $retry,
        public readonly Option $note,
    ) {}

    /**
     * The changes with a note about the agent.
     */
    public function withNote(string $note): self
    {
        return clone ($this, ['note' => new Some($note)]);
    }
}
