<?php

declare(strict_types=1);

namespace App\Resolvers;

use App\Agents\DriverConversationSummary;
use App\Agents\Drivers\Contracts\DriverConversationResolver as DriverConversationResolverContract;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\ConversationVisit;
use App\Models\Drivers\DriverConversation;
use App\Sessions\Values\WorkspaceIdentity;

/**
 * Reads an agent's native conversations with the model and time of each one's last visit, in two bounded reads.
 */
final readonly class DriverConversationResolver implements DriverConversationResolverContract
{
    public function conversations(string $agentId, string $driver, string|null $contextReference): array
    {
        $agent = Agent::query()->findOrFail($agentId);
        $conversations = DriverConversation::query()->ownedBy($agentId)
            ->withResumeProtocol($driver)
            ->withContextReference($contextReference)
            ->where('workspace_identity', WorkspaceIdentity::ofAgent($agent))
            ->limit(self::MOST_CONVERSATIONS)->get()->keyBy('id');

        $lastVisits = ConversationVisit::query()->ofConversations($conversations->keys()->all())->newestObservedFirst()
            ->get()
            ->unique('conversation_id');

        $models = AgentSession::query()->withAnyId(
            $lastVisits->pluck('session_id')->all(),
        )->pluck('model', 'id');

        return array_values($lastVisits->map(fn (ConversationVisit $visit) => new DriverConversationSummary(
            $visit->conversation_id,
            $conversations[$visit->conversation_id]->native_id,
            $conversations[$visit->conversation_id]->context_reference,
            (string) $models[$visit->session_id],
            $visit->observed_at,
        ))->all());
    }
}
