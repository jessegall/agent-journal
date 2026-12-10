<?php

declare(strict_types=1);

namespace Domain\Sequences\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use App\Records\Resources\NumberGroupResource;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Models\Sequence;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sequence run as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SequenceRunResource extends Resource
{
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<SequenceResource>  $sequence
     */
    public function __construct(
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Ulid]
        public readonly string|null $sequenceId,
        public readonly string $name,
        public readonly int $currentStep,
        public readonly SequenceRunStatus $status,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Sequence::class)]
        public readonly RelatedResource $sequence = new RelatedResource(),
    ) {}
}
