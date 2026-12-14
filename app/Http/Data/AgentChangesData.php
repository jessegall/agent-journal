<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
     * @param  Option<string>  $note  that the journal uses the agent itself; none for an agent of the user
     * @param  Option<string>  $failure  why the last delivery failed; none when it did not
     * @param  Option<PageActionData>  $retry  the action that publishes to the agent again after a failure
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        #[DataCollectionOf(PublishedFileChangeData::class)]
        public readonly array $files,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $note,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $failure,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $retry,
    ) {}
}
