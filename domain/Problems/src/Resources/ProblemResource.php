<?php

declare(strict_types=1);

namespace Domain\Problems\Resources;

use App\Actors\ActorReference;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Enums\ProblemStatus;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, ProblemIgnoreResource>  $ignores
     */
    public function __construct(
        public readonly string|null $activeKey,
        public readonly string $fingerprint,
        public readonly CarbonImmutable $since,
        public readonly ProblemObservation $observation,
        public readonly int $version,
        public readonly ProblemStatus $status,
        public readonly CarbonImmutable|null $closedAt,
        public readonly string|null $closedReason,
        public readonly string|null $recipientType,
        #[Ulid]
        public readonly string|null $recipientId,
        #[Ulid]
        public readonly string|null $inboxId,
        #[Ulid, MapInputName('handoff_message')]
        public readonly string|null $messageId,
        public readonly int|null $handoffVersion,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(ProblemIgnoreResource::class)]
        public readonly Collection $ignores = new Collection(),
    ) {}

    /**
     * The agent the problem was handed to; none before a handoff.
     */
    public function recipient(): ActorReference|null
    {
        if (! $this->hasRecipient()) {
            return null;
        }

        return ActorReference::fromStored($this->recipientType, $this->recipientId);
    }

    /**
     * @phpstan-assert-if-true !null $this->recipientType
     * @phpstan-assert-if-true !null $this->recipientId
     */
    private function hasRecipient(): bool
    {
        return $this->recipientType !== null && $this->recipientId !== null;
    }
}
