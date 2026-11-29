<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\OpenJournalStart;

use App\Agents\Commands\ProbeClaimedStart\ProbeClaimedStartCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentRuntime;
use App\Models\Sessions\SessionProcess;
use App\Sessions\StartClaims;
use App\Sessions\StartHeartbeats;
use Generator;
use Illuminate\Support\Str;

#[AtomicChildren('The claimed start is probed in the transaction that claimed it.')]
final readonly class OpenJournalStartHandler implements CommandHandler
{
    private const string CHILD_UNCONFINED = "a connected child's headless turns cannot be confined to its checkout yet";

    public function __construct(
        private StartHeartbeats $heartbeats,
        private StartClaims $claims,
    ) {}

    /**
     * @return Generator<int, ProbeClaimedStartCommand, mixed, string|null>
     */
    public function handle(OpenJournalStartCommand $command): Generator
    {
        $runtime = AgentRuntime::findForSession($command->sessionId);

        if ($runtime === null) {
            return null;
        }

        $claimed = $this->claims->claim($runtime->host_id, $command->sessionId);

        if ($claimed === null) {
            return null;
        }

        $session = $runtime->session()->sole();
        $start = SessionProcess::findClaimedBy($runtime->host_id, $claimed->startKey);

        // A connected child's turns must run confined to its own checkout, which the journal cannot plan yet; the
        // start is refused rather than run unconfined.
        if ($session->parent_session_id !== null) {
            $this->heartbeats->refuseStart($start, self::CHILD_UNCONFINED);

            return null;
        }

        // A resume continues the conversation the owner chose; any other start begins one of its own.
        $runtime->chooseConversation($claimed->conversationTarget ?? (string) Str::uuid());
        $probe = new ProbeClaimedStartCommand($start->id);

        yield $probe;

        return $start->id;
    }
}
