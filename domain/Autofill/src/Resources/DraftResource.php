<?php

declare(strict_types=1);

namespace Domain\Autofill\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Data\DraftValueData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A draft of a creation dialog as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DraftResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $dialog
     * @param  string  $sentence
     * @param  DialogDraftStatus  $status
     * @param  list<DraftValueData>  $values
     * @param  Option<string>  $refusal
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $dialog,
        public readonly string $sentence,
        public readonly DialogDraftStatus $status,
        #[DataCollectionOf(DraftValueData::class)]
        public readonly array $values,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $refusal,
    ) {}
}
