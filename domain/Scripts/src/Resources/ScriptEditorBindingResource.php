<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Agents\Models\Agent;
use App\Agents\Resources\AgentResource;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptEditor;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptEditorBindingResource extends Resource
{
    /**
     * @param  RelatedResource<AgentResource>  $agent
     * @param  RelatedResource<InboxResource>  $chat
     * @param  RelatedResource<ScriptEditorResource>  $editor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $sourceKey,
        #[Ulid]
        public readonly string $ownerId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $chatId,
        public readonly int $generation,
        public readonly CarbonImmutable $dueAt,
        public readonly CarbonImmutable|null $stoppedAt = null,
        public readonly CarbonImmutable|null $removedAt = null,
        public readonly int|null $saveVersion = null,
        #[Ulid]
        public readonly string|null $saveMessageId = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $chat = new RelatedResource(),
        #[RelatedResourceOf(ScriptEditor::class)]
        public readonly RelatedResource $editor = new RelatedResource(),
    ) {}
}
