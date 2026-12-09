<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Agents\Models\Agent;
use App\Agents\Resources\AgentResource;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\ScriptEditor;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly int $generation,
        public readonly CarbonImmutable $dueAt,
        public readonly CarbonImmutable|null $stoppedAt = null,
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $agent = new RelatedResource(),
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $chat = new RelatedResource(),
        #[RelatedResourceOf(ScriptEditor::class)]
        public readonly RelatedResource $editor = new RelatedResource(),
    ) {}
}
