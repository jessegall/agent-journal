<?php

declare(strict_types=1);

namespace Domain\Autofill\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Data\DraftFieldData;
use Domain\Autofill\Data\DraftValueData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A draft of a creation dialog as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DraftResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $inboxId
     * @param  string  $dialog
     * @param  list<DraftFieldData>  $fields
     * @param  string  $sentence
     * @param  DialogDraftStatus  $status
     * @param  list<DraftValueData>  $values
     * @param  Option<string>  $refusal
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<InboxResource>  $inbox
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $inboxId,
        public readonly string $dialog,
        #[DataCollectionOf(DraftFieldData::class)]
        public readonly array $fields,
        public readonly string $sentence,
        public readonly DialogDraftStatus $status,
        #[DataCollectionOf(DraftValueData::class)]
        public readonly array $values,
        public readonly Option $refusal,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
    ) {}
}
