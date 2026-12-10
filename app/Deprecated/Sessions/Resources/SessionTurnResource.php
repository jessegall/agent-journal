<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Agents\Resources\AgentRestartResource;
use App\Agents\Resources\AgentSessionResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sessions\Resources\TurnOriginReceiptResource;

/**
 * A session turn as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SessionTurnResource extends Resource
{
    /**
     * @param  RelatedResource<AgentRestartResource>  $killingRestart
     * @param  Collection<int, TurnOriginReceiptResource>  $originReceipts
     * @param  RelatedResource<AgentSessionResource>  $session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $sessionId,
        public readonly int $runtimeGeneration,
        public readonly int|null $folderGeneration,
        public readonly string $containerName,
        public readonly string|null $containerId,
        public readonly string|null $liveSessionClaim,
        public readonly SessionTurnStatus $status,
        public readonly string $prompt,
        public readonly CarbonImmutable|null $promptAcceptedAt = null,
        #[Ulid]
        public readonly string|null $replyInboxId = null,
        public readonly string $thinkingText = '',
        public readonly int $thinkingRevision = 0,
        public readonly bool $isThinkingTruncated = false,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(AgentRestart::class)]
        public readonly RelatedResource $killingRestart = new RelatedResource(),
        #[DataCollectionOf(TurnOriginReceiptResource::class)]
        public readonly Collection $originReceipts = new Collection(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $session = new RelatedResource(),
    ) {}
}
