<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\States\ContextLine;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The agents a script can run for: every actor that is an agent.
 */
final readonly class AgentRecipient implements ScriptRecipient
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Agent';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return Agent::query()->forActorIds([$actor->getKey()])->exists();
    }

    /**
     * The text as a line in the reply of the hook; text nothing reads now waits for the agent's next turn, once for each
     * occurrence and text.
     */
    #[Override]
    public function send(ScriptRun $run, string $text): ContextLine|Command
    {
        $delivery = $run->delivery();

        if ($delivery->isReadInReply) {
            return $run->lineOf($text);
        }

        $occurrenceKey = $delivery->occurrenceKey->get();
        $source = 'script_notice:'.$occurrenceKey.':'.hash('sha256', $text);
        $actorId = (string) $run->valueAt(['actor', 'id']);

        $data = HoldAgentNoticeData::from([
            'source' => $source,
            'text' => $text,
        ]);

        return new HoldAgentNoticeCommand($actorId, $data);
    }
}
